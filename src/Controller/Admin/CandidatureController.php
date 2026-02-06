<?php

namespace App\Controller\Admin;

use App\Entity\Candidature;
use App\Entity\Users;
use App\Repository\CandidatureRepository;
use App\Service\AuditLogService;
use App\Service\ConsentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/candidatures')]
#[IsGranted('ROLE_ADMIN')]
class CandidatureController extends AbstractController
{
    public function __construct(
        private AuditLogService $auditLogService,
        private ConsentService $consentService,
        private EntityManagerInterface $entityManager, // ✅ Ampio entityManager
    ) {}

    private function logActionWithConsent(
        Users $user,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?bool $consent = null,
        bool $isUserAction = false,
        ?object $entity = null
    ): void {
        error_log("📋 logActionWithConsent appelé - action: $action, user: " . $user->getEmail());
        
        // Log amin'ny entity novaina raha misy, raha tsy izany dia default ny admin user
        $this->auditLogService->log(
            $action,
            $entity ? get_class($entity) : Users::class,
            $entity ? $entity->getId() : $user->getId(),
            $oldValues,
            $newValues,
            $user
        );

        // Raha user action → enregistrer consent
        if ($isUserAction && $consent !== null) {
            $this->consentService->recordConsent($user, 'terms_and_conditions', $consent);
        }
        
        // ✅ Ataovy flush eto miaraka amin'ny entityManager
        $this->entityManager->flush();
        error_log("✅ Flush effectué pour log");
    }

    #[Route('/{id}/status/{newStatus}', name: 'admin_candidatures_update_status', methods: ['GET'])]
    public function updateStatus(
        int $id,
        string $newStatus,
        CandidatureRepository $candidatureRepository,
        Request $request // ✅ Ampio Request
    ): Response {
        error_log("🔄 Début updateStatus - ID: $id, NewStatus: $newStatus");
        
        $candidature = $candidatureRepository->find($id);
        
        if (!$candidature) {
            $this->addFlash('error', 'Candidature non trouvée.');
            return $this->redirectToRoute('admin_offres_index');
        }
        
        // Vérifier que le statut est valide
        $validStatuses = ['envoyée', 'en cours', 'acceptée', 'rejetée'];
        if (!in_array($newStatus, $validStatuses)) {
            $this->addFlash('error', 'Statut invalide.');
            return $this->redirectToRoute('admin_offres_applications', [
                'id' => $candidature->getOffre()->getId()
            ]);
        }
        
        $oldStatus = $candidature->getStatut();
        $candidature->setStatut($newStatus);
        
        // Mettre à jour updatedAt manuellement
        $candidature->setUpdatedAt(new \DateTimeImmutable());
        
        // Si le statut est "acceptée" ou "rejetée", mettre à jour dateReponse
        if (in_array($newStatus, ['acceptée', 'rejetée'])) {
            $candidature->setDateReponse(new \DateTimeImmutable());
        }

        // 👇 LOG ACTION AVANT FLUSH
        $adminUser = $this->getUser();
        
        error_log("👤 Admin user: " . ($adminUser ? get_class($adminUser) : 'null'));

        if ($adminUser instanceof Users) {
            error_log("✅ Admin est une instance de Users - ID: " . $adminUser->getId());
            
            $this->logActionWithConsent(
                $adminUser,
                'candidature_status_updated',
                [
                    'candidature_id' => $candidature->getId(),
                    'old_status' => $oldStatus,
                    'job_title' => $candidature->getOffre()->getTitre(),
                    'company' => $candidature->getOffre()->getCompany()->getCompanyName(),
                ],
                [
                    'candidature_id' => $candidature->getId(),
                    'new_status' => $newStatus,
                    'job_title' => $candidature->getOffre()->getTitre(),
                    'company' => $candidature->getOffre()->getCompany()->getCompanyName(),
                    'updated_at' => $candidature->getUpdatedAt()->format('Y-m-d H:i:s'),
                ],
                null, // consent
                false, // isUserAction
                $candidature // entity
            );
        } else {
            error_log("❌ Admin n'est pas une instance de Users");
            // Fallback: créer un audit log manuellement
            try {
                $auditLog = new \App\Entity\AuditLogs();
                $auditLog->setAction('candidature_status_updated');
                $auditLog->setEntityClass(Candidature::class);
                $auditLog->setEntityId($candidature->getId());
                $auditLog->setOldValues(json_encode(['old_status' => $oldStatus]));
                $auditLog->setNewValues(json_encode(['new_status' => $newStatus]));
                $auditLog->setIpAddress($request->getClientIp());
                $auditLog->setCreatedAt(new \DateTimeImmutable());
                
                $this->entityManager->persist($auditLog);
                $this->entityManager->flush();
                error_log("✅ AuditLog créé manuellement");
            } catch (\Exception $e) {
                error_log("❌ Erreur création manuelle audit log: " . $e->getMessage());
            }
        }
        
        // ✅ Flush ny candidature sy ny auditLog miaraka
        try {
            $this->entityManager->flush();
            error_log("✅ Flush final réussi");
            
            $this->addFlash('success', sprintf(
                'Statut changé de "%s" à "%s".',
                $oldStatus,
                $newStatus
            ));
        } catch (\Exception $e) {
            error_log("❌ Erreur flush: " . $e->getMessage());
            $this->addFlash('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
        
        return $this->redirectToRoute('admin_offres_applications', [
            'id' => $candidature->getOffre()->getId()
        ]);
    }
    
    #[Route('/{id}/details', name: 'admin_candidatures_details', methods: ['GET'])]
    public function details(
        Candidature $candidature
    ): Response {
        return $this->render('admin/candidature/details.html.twig', [
            'candidature' => $candidature,
        ]);
    }
}