<?php

namespace App\Controller\Admin;

use App\Entity\Users;
use App\Entity\CandidateProfile;
use App\Repository\UsersRepository;
use App\Repository\CandidateProfileRepository;
use App\Service\AuditLogService;
use App\Service\ConsentService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/candidates')]
#[IsGranted('ROLE_ADMIN')]
class CandidateController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UsersRepository $usersRepository,
        private CandidateProfileRepository $candidateProfileRepository,
        private AuditLogService $auditLogService, // Ajouter
        private ConsentService $consentService, // Ajouter
    ) {}

    #[Route('', name: 'admin_candidate_index', methods: ['GET'])]
    public function index(Request $request, PaginatorInterface $paginator): Response
    {
        // Solution temporaire : Utilisez directement le repository CandidateProfile
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', 'all');

        try {
            // Utilisez d'abord le repository CandidateProfile
            $queryBuilder = $this->candidateProfileRepository->createQueryBuilder('c')
                ->innerJoin('c.user', 'u')
                ->addSelect('u')
                ->leftJoin('c.professionalPreference', 'p')
                ->addSelect('p')
                ->leftJoin('p.sector', 's')
                ->addSelect('s')
                ->leftJoin('c.qualifications', 'q')
                ->addSelect('q')
                // Exclure les candidats "inactive" (déjà anonymisés)
                ->andWhere('u.status != :inactive')
                ->setParameter('inactive', 'inactive')
                ->orderBy('c.createdAt', 'DESC');

            // Filtre par recherche
            if ($search) {
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->orX(
                        $queryBuilder->expr()->like('u.email', ':search'),
                        $queryBuilder->expr()->like('c.firstName', ':search'),
                        $queryBuilder->expr()->like('c.lastName', ':search')
                    )
                )->setParameter('search', '%' . $search . '%');
            }

            // Filtre par statut
            if ($status !== 'all') {
                $queryBuilder->andWhere('u.status = :status')
                    ->setParameter('status', $status);
            }

            $profiles = $queryBuilder->getQuery()->getResult();

             // Pagination avec KnpPaginatorBundle
            $pagination = $paginator->paginate(
                $queryBuilder, // Requête à paginer
                $request->query->getInt('page', 1), // Numéro de page, 1 par défaut
                10 // Nombre d'éléments par page
            );


            // Transformer les données
            $candidates = array_map(function($profile) {
                $user = $profile->getUser();
                
                return [
                    'id' => $user->getId(),
                    'firstName' => $profile->getFirstName() ?? '',
                    'lastName' => $profile->getLastName() ?? '',
                    'email' => $user->getEmail(),
                    'status' => $user->getStatus(),
                    'createdAt' => $user->getCreatedAt(),
                    'birthDate' => $profile->getBirthDate(),
                    'professionalPreference' => $profile->getProfessionalPreference(),
                    'qualifications' => $profile->getQualifications(),
                    'languages' => $profile->getLanguages()?->toArray() ?? [],
                ];
            }, $pagination->getItems());

            // ✅ CORRECTION: Statistiques SANS les candidats "inactive"
            $qb = $this->usersRepository->createQueryBuilder('u');
            
            // Total: Tous les candidats SAUF "inactive"
            $qbTotal = $qb->select('COUNT(u.id)')
                ->where('u.role = :role')
                ->andWhere('u.status != :inactive')
                ->setParameter('role', 'CANDIDATE')
                ->setParameter('inactive', 'inactive');

            // Validés: Seulement "validated" (pas "inactive")
            $qbValidated = $this->usersRepository->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->where('u.role = :role')
                ->andWhere('u.status = :status')
                ->setParameter('role', 'CANDIDATE')
                ->setParameter('status', 'validated');

            // En attente: Seulement "pending"
            $qbPending = $this->usersRepository->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->where('u.role = :role')
                ->andWhere('u.status = :status')
                ->setParameter('role', 'CANDIDATE')
                ->setParameter('status', 'pending');

            // Rejetés: Seulement "rejected"
            $qbRejected = $this->usersRepository->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->where('u.role = :role')
                ->andWhere('u.status = :status')
                ->setParameter('role', 'CANDIDATE')
                ->setParameter('status', 'rejected');

            // Incomplets: Seulement "incomplete"
            $qbIncomplete = $this->usersRepository->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->where('u.role = :role')
                ->andWhere('u.status = :status')
                ->setParameter('role', 'CANDIDATE')
                ->setParameter('status', 'incomplete');

            $stats = [
                'total' => (int)$qbTotal->getQuery()->getSingleScalarResult(),
                'validated' => (int)$qbValidated->getQuery()->getSingleScalarResult(),
                'pending' => (int)$qbPending->getQuery()->getSingleScalarResult(),
                'rejected' => (int)$qbRejected->getQuery()->getSingleScalarResult(),
                'incomplete' => (int)$qbIncomplete->getQuery()->getSingleScalarResult(),
            ];

        } catch (\Exception $e) {
            // En cas d'erreur, retournez des données vides
            $candidates = [];
            $stats = [
                'total' => 0,
                'pending' => 0,
                'validated' => 0,
                'rejected' => 0,
                'incomplete' => 0,
            ];
        }

        return $this->render('admin/candidate/index.html.twig', [
            'candidates' => $candidates,
            'pagination' => $pagination,
            'stats' => $stats,
            'search' => $search,
            'current_status' => $status,
        ]);
    }

    #[Route('/export', name: 'admin_candidate_export', methods: ['GET'])]
    public function export(): Response
    {
        $users = $this->usersRepository->findBy(['role' => 'CANDIDATE']);
        
        $data = [];
        foreach ($users as $user) {
            $profile = $user->getCandidateProfile();
            
            $data[] = [
                'ID' => $user->getId(),
                'Email' => $user->getEmail(),
                'Prénom' => $profile?->getFirstName(),
                'Nom' => $profile?->getLastName(),
                'Statut' => $user->getStatus(),
                'Date de naissance' => $profile?->getBirthDate()?->format('d/m/Y'),
                'Type de recherche' => $profile?->getProfessionalPreference()?->getSearchType(),
                'Secteur' => $profile?->getProfessionalPreference()?->getSector()?->getName(),
                'Niveau scolaire' => $profile?->getQualifications()?->getEducationLevel(),
                'Expérience' => $profile?->getQualifications()?->getWorkExperience(),
                'Date d\'inscription' => $user->getCreatedAt()->format('d/m/Y H:i'),
            ];
        }
        
        // ✅ 1. Créer le CSV avec BOM UTF-8 pour Excel
        $csv = fopen('php://temp', 'r+');
        
        // ✅ 2. Ajouter BOM UTF-8 (pour Excel)
        fwrite($csv, "\xEF\xBB\xBF");
        
        // ✅ 3. Écrire l'en-tête
        if (!empty($data)) {
            fputcsv($csv, array_keys($data[0]), ';');
        }
        
        // ✅ 4. Écrire les données
        foreach ($data as $row) {
            // Convertir les caractères spéciaux si nécessaire
            $row = array_map(function($value) {
                // Assurer que les valeurs null soient vides
                if ($value === null) return '';
                // Retourner la valeur telle quelle (UTF-8)
                return $value;
            }, $row);
            
            fputcsv($csv, $row, ';');
        }
        
        rewind($csv);
        $csvContent = stream_get_contents($csv);
        fclose($csv);

        // 🔹 Log admin action
        $this->auditLogService->log(
            'export_csv',
            Users::class,
            null,
            null,
            ['count' => count($users)],
            $this->getUser() // admin manao action
        );
        
        $response = new Response($csvContent);
        
        // ✅ 5. Headers avec charset UTF-8
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="candidats_' . date('Y-m-d') . '.csv"');
        
        // ✅ 6. Optionnel: Forcer l'encoding pour certains navigateurs
        $response->setCharset('UTF-8');
        
        return $response;
    }
    
    #[Route('/{id}', name: 'admin_candidate_show', methods: ['GET'])]
    public function show(int $id): Response
    {
        $user = $this->usersRepository->find($id);
        
        if (!$user || $user->getRole() !== 'CANDIDATE') {
            throw $this->createNotFoundException('Candidat non trouvé');
        }

        $profile = $user->getCandidateProfile();

        // **Ampidiro ireto statistique sy variable hafa**:
        $stats = [
            'total' => $this->usersRepository->count(['role' => 'CANDIDATE']),
            'pending' => $this->usersRepository->count(['role' => 'CANDIDATE', 'status' => 'pending']),
            'validated' => $this->usersRepository->count(['role' => 'CANDIDATE', 'status' => 'validated']),
            'rejected' => $this->usersRepository->count(['role' => 'CANDIDATE', 'status' => 'rejected']),
            'incomplete' => $this->usersRepository->count(['role' => 'CANDIDATE', 'status' => 'incomplete']),
        ];

        return $this->render('admin/candidate/index.html.twig', [
            'user' => $user,
            'profile' => $profile,
            'professionalPreference' => $profile?->getProfessionalPreference(),
            'qualifications' => $profile?->getQualifications(),
            'languages' => $profile?->getLanguages()?->toArray() ?? [],
            'documents' => $profile?->getDocuments()?->toArray() ?? [],
            'contacts' => $profile?->getContacts(),
            'stats' => $stats,
            'search' => '', // **Ampidiro eto** - valeur par défaut
            'current_status' => 'all', // **Ampidiro koa ity**
            // **Ampidiro koa ny 'candidates'** satria ilaina ao amin'ny template
            'candidates' => [$this->formatCandidateData($user, $profile)],
        ]);
    }

    // **Fonction auxiliaire** hanamboarana ny data ho an'ny tableau
    private function formatCandidateData($user, $profile): array
    {
        return [
            'id' => $user->getId(),
            'firstName' => $profile?->getFirstName() ?? '',
            'lastName' => $profile?->getLastName() ?? '',
            'email' => $user->getEmail(),
            'status' => $user->getStatus(),
            'createdAt' => $user->getCreatedAt(),
            'birthDate' => $profile?->getBirthDate(),
            'professionalPreference' => $profile?->getProfessionalPreference(),
            'qualifications' => $profile?->getQualifications(),
            'languages' => $profile?->getLanguages()?->toArray() ?? [],
        ];
    }

    private function logActionWithConsent(Users $user, string $action, ?array $oldValues = null, ?array $newValues = null, ?bool $consent = null, bool $isUserAction = false)
    {
        // Always log
        $this->auditLogService->log($action, Users::class, $user->getId(), $oldValues, $newValues, $user);

        // Only record consent if it's a user action
        if ($isUserAction && $consent !== null) {
            $this->consentService->recordConsent($user, 'terms_and_conditions', $consent);
        }
    }
    
    #[Route('/{id}/validate', name: 'admin_candidate_validate', methods: ['POST'])]
    public function validate(Request $request, int $id): Response
    {
        $user = $this->usersRepository->find($id);
        
        if (!$user || $user->getRole() !== 'CANDIDATE') {
            throw $this->createNotFoundException('Candidat non trouvé');
        }

        if ($this->isCsrfTokenValid('validate' . $user->getId(), $request->request->get('_token'))) {

            // 1️ Mitahiry ny status taloha
            $oldStatus = $user->getStatus();
            // 2️ Manova ny status ho validated
            $user->setStatus('validated');


            $this->entityManager->flush();

            $this->logActionWithConsent(
                $user,
                'validated',
                ['status' => $oldStatus],
                ['status' => 'validated'],
                true
            );
            
            $this->addFlash('success', 'Candidat validé avec succès!');
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => true]);
        }

        return $this->redirectToRoute('admin_candidate_index');
    }
    
    #[Route('/{id}/reject', name: 'admin_candidate_reject', methods: ['POST'])]
    public function reject(Request $request, int $id): Response
    {
        $user = $this->usersRepository->find($id);
        
        if (!$user || $user->getRole() !== 'CANDIDATE') {
            throw $this->createNotFoundException('Candidat non trouvé');
        }

        if ($this->isCsrfTokenValid('reject' . $user->getId(), $request->request->get('_token'))) {

              // 1️ Mitahiry ny status taloha
            $oldStatus = $user->getStatus();
            // 2️ Manova ny status ho rejected
            $user->setStatus('rejected');
            $this->entityManager->flush();

            $this->logActionWithConsent(
                $user,
                'rejected',
                ['status' => $oldStatus],
                ['status' => 'rejected'],
                true
            );
            
            $this->addFlash('success', 'Candidat rejeté avec succès!');
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => true]);
        }

        return $this->redirectToRoute('admin_candidate_index');
    }
    
    #[Route('/{id}/pending', name: 'admin_candidate_pending', methods: ['POST'])]
    public function pending(Request $request, int $id): Response
    {
        $user = $this->usersRepository->find($id);
        
        if (!$user || $user->getRole() !== 'CANDIDATE') {
            throw $this->createNotFoundException('Candidat non trouvé');
        }

        if ($this->isCsrfTokenValid('pending' . $user->getId(), $request->request->get('_token'))) {

              // 1️ Mitahiry ny status taloha
            $oldStatus = $user->getStatus();

            // 2️ Manova ny status ho pending
            $user->setStatus('pending');
            $this->entityManager->flush();

             $this->logActionWithConsent(
                $user,
                'pending',
                ['status' => $oldStatus],
                ['status' => 'pending'],
                true
            );
            
            $this->addFlash('success', 'Candidat remis en attente!');
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        return $this->redirectToRoute('admin_candidate_index');
    }
    
    #[Route('/{id}/delete', name: 'admin_candidate_delete', methods: ['POST'])]
    public function delete(Request $request, int $id): Response
    {
        $user = $this->usersRepository->find($id);
        
        if (!$user || $user->getRole() !== 'CANDIDATE') {
            throw $this->createNotFoundException('Candidat non trouvé');
        }

        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {

             $oldValues = [
                'email' => $user->getEmail(),
                'status' => $user->getStatus(),
            ];

            // Anonymiser les données pour RGPD
            if ($profile = $user->getCandidateProfile()) {
                $profile->setFirstName('Anonyme');
                $profile->setLastName('Anonyme');
                $profile->setBirthDate(null);
                
                if ($contacts = $profile->getContacts()) {
                    $contacts->setPhone(null);
                    $contacts->setWhatsapp(null);
                }
            }
            
            $user->setEmail('deleted_' . $user->getId() . '@example.com');
            $user->setStatus('inactive');
            
            $this->entityManager->flush();

             $this->auditLogService->logDeleted(
                'Users',
                $user->getId(),
                $oldValues,
                $user
            );

             $this->consentService->recordConsent(
                $user,
                'terms_and_conditions',
                false
            );
            
            $this->addFlash('success', 'Candidat supprimé (anonymisé) avec succès!');
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        return $this->redirectToRoute('admin_candidate_index');
    }
    
    #[Route('/{id}/documents', name: 'admin_candidate_documents', methods: ['GET'])]
    public function documents(int $id): Response
    {
        $user = $this->usersRepository->find($id);
        
        if (!$user || $user->getRole() !== 'CANDIDATE') {
            throw $this->createNotFoundException('Candidat non trouvé');
        }

        $profile = $user->getCandidateProfile();
        $documents = $profile?->getDocuments()?->toArray() ?? [];

        return $this->render('admin/candidate/documents.html.twig', [
            'user' => $user,
            'profile' => $profile,
            'documents' => $documents,
        ]);
    }
    
    #[Route('/{id}/contact', name: 'admin_candidate_contact', methods: ['GET'])]
    public function contact(int $id): Response
    {
        $user = $this->usersRepository->find($id);
        
        if (!$user || $user->getRole() !== 'CANDIDATE') {
            throw $this->createNotFoundException('Candidat non trouvé');
        }

        $profile = $user->getCandidateProfile();
        $contacts = $profile?->getContacts();

        return $this->render('admin/candidate/contact.html.twig', [
            'user' => $user,
            'profile' => $profile,
            'contacts' => $contacts,
        ]);
    }

    #[Route('/{id}/modal-data', name: 'admin_candidate_modal_data', methods: ['GET'])]
    public function modalData(int $id): JsonResponse
    {
        try {
            $user = $this->usersRepository->find($id);
            
            if (!$user || $user->getRole() !== 'CANDIDATE') {
                return $this->json(['error' => 'Candidat non trouvé'], 404);
            }
    
            $profile = $user->getCandidateProfile();
            $professionalPreference = $profile?->getProfessionalPreference();
            $qualifications = $profile?->getQualifications();
    
            $data = [
                'id' => $user->getId(),
                'firstName' => $profile?->getFirstName() ?? '',
                'lastName' => $profile?->getLastName() ?? '',
                'email' => $user->getEmail(),
                'status' => $user->getStatus(),
                'createdAt' => $user->getCreatedAt()->format('c'),
                'professionalPreference' => null,
                'qualifications' => null,
                'languages' => [],
            ];
    
            // Gestion professionnelle avec vérifications
            if ($professionalPreference) {
                $prefData = [];
                
                // searchType
                if (method_exists($professionalPreference, 'getSearchType')) {
                    $prefData['searchType'] = $professionalPreference->getSearchType();
                }
                
                // sector
                if (method_exists($professionalPreference, 'getSector') && $professionalPreference->getSector()) {
                    $prefData['sector'] = $professionalPreference->getSector()->getName();
                }
                
                // salary - tester différents noms
                $salary = null;
                $salaryMethods = ['getDesiredSalary', 'getSalary', 'getExpectedSalary', 'getWishedSalary'];
                foreach ($salaryMethods as $method) {
                    if (method_exists($professionalPreference, $method)) {
                        $salary = $professionalPreference->$method();
                        break;
                    }
                }
                $prefData['salary'] = $salary;
                
                // availability - tester différents noms
                $availability = null;
                $availabilityMethods = ['getAvailability', 'getDisponibility', 'getJobAvailability'];
                foreach ($availabilityMethods as $method) {
                    if (method_exists($professionalPreference, $method)) {
                        $availability = $professionalPreference->$method();
                        break;
                    }
                }
                $prefData['availability'] = $availability;
                
                $data['professionalPreference'] = $prefData;
            }
    
            // Gestion qualifications
            if ($qualifications) {
                $qualData = [];
                
                if (method_exists($qualifications, 'getEducationLevel')) {
                    $qualData['educationLevel'] = $qualifications->getEducationLevel();
                }
                
                if (method_exists($qualifications, 'getWorkExperience')) {
                    $qualData['workExperience'] = $qualifications->getWorkExperience();
                }
                
                // skills - tester différents noms
                $skills = null;
                $skillsMethods = ['getSkills', 'getCompetences', 'getAbilities'];
                foreach ($skillsMethods as $method) {
                    if (method_exists($qualifications, $method)) {
                        $skills = $qualifications->$method();
                        break;
                    }
                }
                $qualData['skills'] = $skills;
                
                $data['qualifications'] = $qualData;
            }
    
            // Gestion languages
            if ($profile && method_exists($profile, 'getLanguages')) {
                $languages = $profile->getLanguages();
                if ($languages) {
                    $data['languages'] = array_map(function($lang) {
                        return [
                            'language' => method_exists($lang, 'getLanguage') ? $lang->getLanguage() : '',
                            'level' => method_exists($lang, 'getLevel') ? $lang->getLevel() : '',
                        ];
                    }, $languages->toArray());
                }
            }
    
            return $this->json($data);
            
        } catch (\Exception $e) {
            return $this->json([
                'error' => 'Erreur serveur',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    
}