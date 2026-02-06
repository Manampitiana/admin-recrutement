<?php
namespace App\Controller\Admin;

use App\Entity\Offre;
use App\Entity\Users;
use App\Form\OffreType;
use App\Repository\CandidateProfileRepository;
use App\Repository\CandidatureRepository;
use App\Repository\CompaniesRepository;
use App\Repository\OffreRepository;
use App\Service\AuditLogService;
use App\Service\ConsentService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/offres')]
#[IsGranted('ROLE_ADMIN')]
class OffreController extends AbstractController
{

    public function __construct(
        private AuditLogService $auditLogService, // Ajouter
        private ConsentService $consentService, // Ajouter
    ) {}
    #[Route('/', name: 'admin_offres_index')]
    public function index(
        OffreRepository $offreRepository,
        CompaniesRepository $companyRepository,
        Request $request,
        PaginatorInterface $paginator
    ): Response {
        // Récupérer les filtres
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', 'all');
        $companyId = $request->query->get('company') ? (int)$request->query->get('company') : null;
        
        // Créer un QueryBuilder avec les filtres
        $queryBuilder = $offreRepository->createQueryBuilder('o')
            ->leftJoin('o.company', 'c')
            ->addSelect('c')
            ->orderBy('o.createdAt', 'DESC');

        if ($search) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->orX(
                    $queryBuilder->expr()->like('o.titre', ':search'),
                    $queryBuilder->expr()->like('o.reference', ':search'),
                    $queryBuilder->expr()->like('o.lieu', ':search'),
                    $queryBuilder->expr()->like('c.companyName', ':search')
                )
            )->setParameter('search', '%' . $search . '%');
        }

        if ($status && $status !== 'all') {
            $queryBuilder->andWhere('o.statut = :status')
                ->setParameter('status', $status);
        }

        if ($companyId) {
            $queryBuilder->andWhere('c.id = :companyId')
                ->setParameter('companyId', $companyId);
        }

        // Pagination
        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10
        );

        // Récupérer les offres paginées
        $offres = $pagination->getItems();

        // Statistiques
        $stats = [
            'total' => $offreRepository->count([]),
            'active' => $offreRepository->count(['statut' => 'publiée']),
            'draft' => $offreRepository->count(['statut' => 'brouillon']),
            'closed' => $offreRepository->count(['statut' => 'clôturée']),
            'totalVues' => $offreRepository->getTotalVues(),
            'totalCandidatures' => $offreRepository->getTotalCandidatures(),
            // 'totalCandidatures' => 0,
        ];
        
        // Entreprises validées pour le filtre
        $companies = $companyRepository->createQueryBuilder('c')
            ->join('c.user', 'u')
            ->where('u.status = :status')
            ->andWhere('u.status NOT IN (:excluded)')
            ->setParameter('status', 'validated')
            ->setParameter('excluded', ['inactive', 'deleted'])
            ->orderBy('c.companyName', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/offre/index.html.twig', [
            'offres' => $offres, // Objets Offre directement
            'pagination' => $pagination,
            'stats' => $stats,
            'companies' => $companies,
            'search' => $search,
            'current_status' => $status,
            'selected_company' => $companyId,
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
    
    #[Route('/nouvelle', name: 'admin_offres_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CompaniesRepository $companyRepository
    ): Response {
        $offre = new Offre();
        
        // ✅ CRITICAL: Set default status BEFORE form handling
        $offre->setStatut('brouillon');
        
        // Pré-sélectionner une entreprise si ID fourni
        $companyId = $request->query->get('companyId');
        if ($companyId) {
            $company = $companyRepository->find($companyId);
            if ($company) {
                $user = $company->getUser();
                if ($user && $user->getStatus() === 'validated') {
                    $offre->setCompany($company);
                }
            }
        }
        
        // Récupérer les entreprises validées
        $validatedCompanies = $companyRepository->createQueryBuilder('c')
            ->join('c.user', 'u')
            ->where('u.status = :status')
            ->andWhere('u.status NOT IN (:excluded)')
            ->setParameter('status', 'validated')
            ->setParameter('excluded', ['inactive', 'deleted'])
            ->orderBy('c.companyName', 'ASC')
            ->getQuery()
            ->getResult();
        
        $form = $this->createForm(OffreType::class, $offre);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            // ✅ Override status based on button clicked
            $submittedStatus = $request->request->get('status');
            
            if ($submittedStatus && in_array($submittedStatus, ['brouillon', 'publiée', 'clôturée'])) {
                $offre->setStatut($submittedStatus);
            }
            
            // Si l'offre est publiée, mettre à jour la date de publication
            if ($offre->getStatut() === 'publiée' && !$offre->getPublishedAt()) {
                $offre->setPublishedAt(new \DateTimeImmutable());
            }

            // ✅ Copier secteurs depuis la company
            $company = $offre->getCompany();
            if ($company && $company->getSector()) {
                $offre->setSecteurs([$company->getSector()->getName()]); // na id raha ilaina
            }
            
            $entityManager->persist($offre);
            $entityManager->flush();

            $this->logActionWithConsent(
                $this->getUser(),  // Admin
                'created',         // Action
                null,              // Old values (none)
                [
                    'titre' => $offre->getTitre(),
                    'statut' => $offre->getStatut(),
                    'company' => $offre->getCompany() ? $offre->getCompany()->getCompanyName() : null
                ],
                null,              // consent (none)
                false,             // isUserAction
                $offre             // entity = l'objet Offre
            );
            
            $message = $offre->getStatut() === 'publiée' 
                ? 'Offre publiée avec succès!' 
                : 'Offre enregistrée en brouillon.';
            
            $this->addFlash('success', $message);
            
            return $this->redirectToRoute('admin_offres_index');
        }
        
        return $this->render('admin/offre/new.html.twig', [
            'form' => $form,
            'offre' => $offre,
            'companies' => $validatedCompanies,
        ]);
    }
    
    #[Route('/{id}/editer', name: 'admin_offres_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Offre $offre,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(OffreType::class, $offre);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            // ✅ Override status based on button clicked
            $submittedStatus = $request->request->get('status');
            
            if ($submittedStatus && in_array($submittedStatus, ['brouillon', 'publiée', 'clôturée'])) {
                $offre->setStatut($submittedStatus);
            }
            
            // Si le statut passe à "publiée" et n'a pas encore de date de publication
            if ($offre->getStatut() === 'publiée' && !$offre->getPublishedAt()) {
                $offre->setPublishedAt(new \DateTimeImmutable());
            }

             // ✅ Copier secteurs depuis la company à chaque edit
            $company = $offre->getCompany();
            if ($company && $company->getSector()) {
                $offre->setSecteurs([$company->getSector()->getName()]);
            } else {
                $offre->setSecteurs([]); // si aucune company ou sector
            }
            
            $entityManager->flush();
            
            $this->addFlash('success', 'Offre modifiée avec succès.');
            return $this->redirectToRoute('admin_offres_index');
        }
        
        return $this->render('admin/offre/edit.html.twig', [
            'form' => $form,
            'offre' => $offre,
        ]);
    }
    
    #[Route('/{id}/publier', name: 'admin_offres_publish', methods: ['POST'])]
    public function publish(
        Request $request,
        Offre $offre,
        EntityManagerInterface $entityManager
    ): Response {
        // ✅ Vérifier CSRF token
        if (!$this->isCsrfTokenValid('publish' . $offre->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_offres_index');
        }
        
        $offre->setStatut('publiée');
        
        if (!$offre->getPublishedAt()) {
            $offre->setPublishedAt(new \DateTimeImmutable());
        }
        
        $entityManager->flush();
        
        $this->addFlash('success', 'Offre publiée avec succès!');
        return $this->redirectToRoute('admin_offres_index');
    }
    
    #[Route('/{id}/cloturer', name: 'admin_offres_close', methods: ['POST'])]
    public function close(
        Request $request,
        Offre $offre,
        EntityManagerInterface $entityManager
    ): Response {
        // ✅ Vérifier CSRF token
        if (!$this->isCsrfTokenValid('close' . $offre->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_offres_index');
        }
        
        $offre->setStatut('clôturée');
        $entityManager->flush();
        
        $this->addFlash('success', 'Offre clôturée avec succès.');
        return $this->redirectToRoute('admin_offres_index');
    }
    
    #[Route('/{id}/supprimer', name: 'admin_offres_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Offre $offre,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete' . $offre->getId(), $request->request->get('_token'))) {
            $entityManager->remove($offre);
            $entityManager->flush();
            
            $this->addFlash('success', 'Offre supprimée avec succès.');
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }
        
        return $this->redirectToRoute('admin_offres_index');
    }
    
    // #[Route('/{id}/candidatures', name: 'admin_offres_applications')]
    // public function applications(Offre $offre): Response
    // {
    //     // TODO: Récupérer les candidatures pour cette offre
    //     // Pour l'instant, on retourne une page vide
    //     return $this->render('admin/offre/applications.html.twig', [
    //         'offre' => $offre,
    //         'candidatures' => [], // À implémenter plus tard
    //     ]);
    // }

   #[Route('/{id}/candidatures', name: 'admin_offres_applications')]
    public function applications(
        Offre $offre,
        CandidatureRepository $candidatureRepository
    ): Response {
        $candidatures = $candidatureRepository->findByOffre($offre->getId());
        $stats = $candidatureRepository->getStatsForOffre($offre->getId());

        return $this->render('admin/offre/applications.html.twig', [
            'offre' => $offre,
            'candidatures' => $candidatures, // Envoyer directement les objets
            'stats' => $stats,
        ]);
    }
    
}