<?php

namespace App\Controller\Admin;

use App\Entity\CandidateProfile;
use App\Entity\Consents;
use App\Service\AuditLogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CandidateAdminController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AuditLogService $auditLogService
    ) {}

    #[Route('/admin/candidate/{id}/validate', name: 'admin_candidate_validate')]
    public function validateCandidate(CandidateProfile $candidate): Response
    {
        // 1️⃣ Changer le status du candidate
        $candidate->setProfileStatus('validated');

        // 2️⃣ Persister le candidate
        $this->entityManager->persist($candidate);

        // 3️⃣ Créer le consent si nécessaire
        $consent = new Consents();
        // Correction: utiliser setUser et non setCandidate
        $user = $candidate->getUser();
        if ($user) {
            $consent->setUser($user);
            $consent->setConsentType('terms_and_conditions');
            $consent->setAccepted(true); // ou setAcceptedAt? Regardons l'entité Consents
            // Si l'entité Consents a un champ accepted (bool) et un champ acceptedAt (DateTime), il faut les setter.
            // D'après ConsentService, on utilise setAccepted(bool) et il n'y a pas de setAcceptedAt.
            // Dans ConsentService, on fait $consent->setAccepted($accepted) et on ne sette pas de date.
            // Mais dans l'entité Consents, il y a peut-être un champ createdAt qui est défini automatiquement.
            // On va donc faire:
            $consent->setAccepted(true);
            // Si l'entité a un champ createdAt, il est peut-être défini dans le constructeur.
        }

        $this->entityManager->persist($consent);

        // 4️⃣ Flusher toutes les modifications
        $this->entityManager->flush();

        // 5️⃣ Créer l'audit log manuellement
        $this->auditLogService->logValidated(
            CandidateProfile::class,
            $candidate->getId()
        );

        // 6️⃣ Retour ou message
        $this->addFlash('success', 'Candidate validated successfully!');

        return $this->redirectToRoute('admin_candidate_list');
    }
}