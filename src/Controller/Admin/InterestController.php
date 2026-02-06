<?php

namespace App\Controller\Admin;

use App\Entity\InterestRequests;
use App\Entity\Users;
use App\Repository\InterestRequestsRepository;
use App\Service\AuditLogService;
use App\Service\ConsentService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/interest')]
#[IsGranted('ROLE_ADMIN')]
final class InterestController extends AbstractController
{

    public function __construct(
        private AuditLogService $auditLogService, // Ajouter
        private ConsentService $consentService, // Ajouter
    ) {}
    #[Route('/', name: 'admin_interest')]
    public function index(
        InterestRequestsRepository $repository,
        Request $request,
        PaginatorInterface $paginator
    ): Response {
        // Récupérer les filtres
        $status = $request->query->get('status', 'all');
        $search = $request->query->get('search', '');
        
        // Créer le query builder avec jointures
        $queryBuilder = $repository->createQueryBuilder('ir')
            ->leftJoin('ir.company', 'c')
            ->leftJoin('c.user', 'cu')
            ->leftJoin('ir.candidate', 'ca')
            ->leftJoin('ca.user', 'cau')
            ->leftJoin('ca.professionalPreference', 'pp')
            ->leftJoin('pp.sector', 's')
            ->leftJoin('c.sector', 'cs')
            ->addSelect('c', 'cu', 'ca', 'cau', 'pp', 's', 'cs') // IMPORTANT: Select les relations
            ->orderBy('ir.createdAt', 'DESC');

        // Appliquer le filtre de statut
        if ($status && $status !== 'all' && in_array($status, ['sent', 'reviewed', 'approved', 'rejected'])) {
            $queryBuilder->andWhere('ir.status = :status')
                ->setParameter('status', $status);
        }

        // Appliquer la recherche
        if ($search) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->orX(
                    'c.companyName LIKE :search',
                    'ca.firstName LIKE :search',
                    'ca.lastName LIKE :search',
                    'cu.email LIKE :search',
                    'cau.email LIKE :search'
                )
            )->setParameter('search', '%' . $search . '%');
        }

        // Paginer les résultats
        $pagination = $paginator->paginate(
            $queryBuilder->getQuery(),
            $request->query->getInt('page', 1),
            10 // OVAINA ITY - nombre d'items par page
        );
        
        // Calculer les stats depuis TOUS les résultats (sans pagination)
        $statsQueryBuilder = $repository->createQueryBuilder('ir');
        
        // Appliquer la recherche aux stats aussi (raha ilaina)
        if ($search) {
            $statsQueryBuilder
                ->leftJoin('ir.company', 'sc')
                ->leftJoin('ir.candidate', 'sca')
                ->andWhere(
                    $statsQueryBuilder->expr()->orX(
                        'sc.companyName LIKE :search',
                        'sca.firstName LIKE :search',
                        'sca.lastName LIKE :search'
                    )
                )->setParameter('search', '%' . $search . '%');
        }
        
        $allInterests = $statsQueryBuilder->getQuery()->getResult();
        
        $stats = [
            'total' => count($allInterests),
            'sent' => count(array_filter($allInterests, fn($i) => $i->getStatus() === 'sent')),
            'reviewed' => count(array_filter($allInterests, fn($i) => $i->getStatus() === 'reviewed')),
            'approved' => count(array_filter($allInterests, fn($i) => $i->getStatus() === 'approved')),
            'rejected' => count(array_filter($allInterests, fn($i) => $i->getStatus() === 'rejected')),
        ];
        
        return $this->render('admin/interest/index.html.twig', [
            'pagination' => $pagination, // MANDEFA PAGINATION FOTSINY
            'stats' => $stats,
            'currentFilter' => $status,
            'search' => $search,
        ]);
    }

    private function logActionWithConsent(
        Users $user,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?bool $consent = null,
        bool $isUserAction = false,
        ?object $entity = null // eto no ampidirana ilay object novaina
    ) {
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
    }

    
    #[Route('/export', name: 'admin_interest_export')]
    public function export(InterestRequestsRepository $repository): Response
    {
        $interests = $repository->findAll();
        
        $csv = fopen('php://temp', 'r+');
        fwrite($csv, "\xEF\xBB\xBF"); // BOM UTF-8
        
        // En-têtes
        fputcsv($csv, [
            'ID',
            'Date',
            'Entreprise',
            'Secteur',
            'Candidat',
            'Type recherche',
            'Statut',
            'Email entreprise'
        ], ';');
        
        // Données
        foreach ($interests as $interest) {
            $company = $interest->getCompany();
            $candidate = $interest->getCandidate();
            
            fputcsv($csv, [
                $interest->getId(),
                $interest->getCreatedAt()->format('d/m/Y H:i'),
                $company ? $company->getCompanyName() : 'N/A',
                $company && $company->getSector() ? $company->getSector()->getNameEn() : 'N/A',
                $candidate ? $candidate->getFirstName() . ' ' . $candidate->getLastName() : 'N/A',
                $candidate && $candidate->getProfessionalPreference() ? 
                    $candidate->getProfessionalPreference()->getSearchType() : 'N/A',
                $interest->getStatus(),
                $company && $company->getUser() ? $company->getUser()->getEmail() : 'N/A'
            ], ';');
        }
        
        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);

         // 🔹 Log admin action
        $this->auditLogService->log(
            'export_csv',
            InterestRequests::class,
            null,
            null,
            ['count' => count($interests)],
            $this->getUser() // admin manao action
        );
        
        $response = new Response($content);
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="demandes_interet_' . date('Y-m-d') . '.csv"');
        
        return $response;
    }
    
    #[Route('/{id}/update-status', name: 'admin_interest_update_status', methods: ['POST'])]
    public function updateStatus(
        int $id,
        Request $request,
        InterestRequestsRepository $repository,
        EntityManagerInterface $em
    ): Response {
        $interest = $repository->find($id);
        
        if (!$interest) {
            throw $this->createNotFoundException('Demande non trouvée');
        }
        
        $status = $request->request->get('status');
        $validStatuses = ['sent', 'reviewed', 'approved', 'rejected'];
        
        if (!in_array($status, $validStatuses)) {
            $this->addFlash('error', 'Statut invalide');
            return $this->redirectToRoute('admin_interest_requests');
        }
        
        // 1️ Mitahiry ny status taloha
        $oldStatus = $interest->getStatus();
        
        $interest->setStatus($status);

        $em->flush();

        // 👇 LOG ACTION
        $adminUser = $this->getUser();

        if ($adminUser instanceof Users) {
            $this->logActionWithConsent(
                $adminUser,
                'interest_status_updated',
                ['status' => $oldStatus],
                ['status' => $status],
                null,
                false, // admin action → tsy consent user
                $interest // ✅ eto no ampitaina ilay entity InterestRequests
            );
        }
        
        $this->addFlash('success', 'Statut mis à jour avec succès');
        return $this->redirectToRoute('admin_interest');
    }
}