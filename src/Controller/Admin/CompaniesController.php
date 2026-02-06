<?php

namespace App\Controller\Admin;

use App\Entity\CandidateProfile;
use App\Entity\Companies;
use App\Entity\InterestRequests;
use App\Entity\Sector;
use App\Entity\Users;
use App\Repository\CompaniesRepository;
use App\Repository\OffreRepository;
use App\Repository\SectorRepository;
use App\Repository\UsersRepository;
use App\Service\AuditLogService;
use App\Service\ConsentService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/companies')]
#[IsGranted('ROLE_ADMIN')]
class CompaniesController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CompaniesRepository $companiesRepository,
        private UsersRepository $usersRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private AuditLogService $auditLogService, // Ajouter
        private ConsentService $consentService, // Ajouter
    ) {}

    
    

    #[Route('', name: 'admin_companies_index', methods: ['GET'])]
    public function index(
        Request $request, 
        PaginatorInterface $paginator, 
        SectorRepository $sectorRepository,
        OffreRepository $offreRepository  // ✅ Ampio ny OffreRepository
    ): Response
    {
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', 'all');
    
        // QueryBuilder pour les entreprises
        $queryBuilder = $this->companiesRepository->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->addSelect('u')
            ->leftJoin('c.sector', 's')
            ->addSelect('s')
            ->orderBy('c.createdAt', 'DESC');
    
        // Filtre par recherche
        if ($search) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->orX(
                    $queryBuilder->expr()->like('c.companyName', ':search'),
                    $queryBuilder->expr()->like('u.email', ':search'),
                    $queryBuilder->expr()->like('c.contactPerson', ':search'),
                    $queryBuilder->expr()->like('c.phone', ':search')
                )
            )->setParameter('search', '%' . $search . '%');
        }
    
        // Filtre par statut
        if ($status !== 'all') {
            if ($status === 'inactive') {
                $queryBuilder->andWhere('u IS NULL OR u.status = :status')
                    ->setParameter('status', $status);
            } else {
                $queryBuilder->andWhere('u.status = :status')
                    ->setParameter('status', $status);
            }
        } else {
            // Raha 'all', esorina ny 'inactive' SY 'deleted'
            $queryBuilder->andWhere('u IS NOT NULL')
                ->andWhere('u.status NOT IN (:excluded)')
                ->setParameter('excluded', ['inactive', 'deleted']);
        }

        // Pagination
        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10
        );
    
        // ✅ 1. Maka ny companies ho entités
        $companiesEntities = $queryBuilder->getQuery()->getResult();
        
        // ✅ 2. Maka ny IDs amin'ny companies rehetra (pour calculer stats)
        $allCompanyIds = array_map(function($company) {
            return $company->getId();
        }, $companiesEntities);
        
        // ✅ 3. Calculer le nombre d'offres actives pour CHAQUE entreprise (pour le tableau)
        $activeOffersByCompany = [];
        if (!empty($allCompanyIds)) {
            $offersCount = $offreRepository->countActiveOffersByCompanies($allCompanyIds);
            foreach ($offersCount as $result) {
                $activeOffersByCompany[$result['company_id']] = $result['offers_count'];
            }
        }
        
        // ✅ 4. Transformer en tableau miaraka amin'ny nombre d'offres
        $companiesData = array_map(function($company) use ($activeOffersByCompany) {
            $user = $company->getUser();
            $companyId = $company->getId();
            
            return [
                'id' => $companyId,
                'name' => $company->getCompanyName(),
                'sector' => $company->getSector() ? $company->getSector()->getName() : 'Non spécifié',
                'contactPerson' => $company->getContactPerson(),
                'phone' => $company->getPhone(),
                'email' => $user ? $user->getEmail() : null,
                'status' => $user ? $user->getStatus() : 'inactive',
                'createdAt' => $company->getCreatedAt(),
                'validatedAt' => $company->getValidatedAt(),
                'activeOffersCount' => $activeOffersByCompany[$companyId] ?? 0, // ✅ Nombre d'offres par entreprise
            ];
        }, $pagination->getItems());

        $sectors = $sectorRepository->findBy([], ['nameEn' => 'ASC']);
        if (empty($sectors)) {
            $sectors = $this->createDefaultSectors();
        }
        
        // ✅ 5. CALCULER LES STATISTIQUES AVEC LES OFFRES ACTIVES
        // Total : toutes les entreprises
        $total = $this->companiesRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->leftJoin('c.user', 'u')
            ->where('u IS NOT NULL')
            ->andWhere('u.status NOT IN (:excluded)')
            ->setParameter('excluded', ['inactive', 'deleted'])
            ->getQuery()
            ->getSingleScalarResult();
    
        // Validated
        $validated = $this->companiesRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->leftJoin('c.user', 'u')
            ->where('u.status = :status')
            ->setParameter('status', 'validated')
            ->getQuery()
            ->getSingleScalarResult();
    
        // Pending
        $pending = $this->companiesRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->leftJoin('c.user', 'u')
            ->where('u.status = :status')
            ->setParameter('status', 'pending')
            ->getQuery()
            ->getSingleScalarResult();
    
        // Rejected
        $rejected = $this->companiesRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->leftJoin('c.user', 'u')
            ->where('u.status = :status')
            ->setParameter('status', 'rejected')
            ->getQuery()
            ->getSingleScalarResult();
        
        // ✅ 6. CALCULER LE NOMBRE TOTAL D'OFFRES ACTIVES (pour la statistique)
        $activeOffers = $offreRepository->countAllActiveOffers();
    
        $stats = [
            'total' => (int)$total,
            'validated' => (int)$validated,
            'pending' => (int)$pending,
            'rejected' => (int)$rejected,
            'activeOffers' => (int)$activeOffers, // ✅ Nombre TOTAL d'offres actives
        ];
    
        return $this->render('admin/companies/index.html.twig', [
            'companies' => $companiesData,
            'stats' => $stats,
            'search' => $search,
            'current_status' => $status,
            'pagination' => $pagination,
            'total' => $total,
            'sectors' => $sectors,
        ]);
    }
    
    /**
     * Créer des secteurs par défaut si la base est vide
     */
    private function createDefaultSectors(): array
    {
        $defaultSectors = [
            'Informatique & Tech',
            'Finance & Banque',
            'Santé & Médical',
            'Commerce & Vente',
            'Industrie & Production',
            'Services & Conseil',
            'Éducation & Formation',
            'Art & Culture',
            'Tourisme & Hôtellerie',
            'Agriculture & Agroalimentaire'
        ];
        
        $sectors = [];
        foreach ($defaultSectors as $sectorName) {
            $sector = new Sector();
            $sector->setName($sectorName);
            $sector->setNameEn($sectorName);
            $sector->setCreatedAt(new \DateTimeImmutable());
            
            $this->entityManager->persist($sector);
            $sectors[] = $sector;
        }
        
        $this->entityManager->flush();
        
        return $sectors;
    }

    private function logActionWithConsent(
        Users $targetUser,       // ilay user affected
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?bool $consent = null,
        bool $isUserAction = false
    )
    {
        $admin = $this->getUser(); // ilay admin izay manao action

        // Log action: targetUser no entity, admin no user
        $this->auditLogService->log($action, Users::class, $targetUser->getId(), $oldValues, $newValues, $admin);

        if ($isUserAction && $consent !== null) {
            $this->consentService->recordConsent($targetUser, 'terms_and_conditions', $consent);
        }
    }


    #[Route('/export', name: 'admin_companies_export', methods: ['GET'])]
    public function export(): Response
    {
        $companies = $this->companiesRepository->findAll();
        
        $data = [];
        foreach ($companies as $company) {
            $data[] = [
                'ID' => $company->getId(),
                'Nom' => $company->getCompanyName(),
                'Secteur' => $company->getSector() ? $company->getSector()->getName() : '',
                'Contact' => $company->getContactPerson(),
                'Email' => $company->getUser()->getEmail(),
                'Téléphone' => $company->getPhone(),
                'Statut' => $company->getUser()->getStatus(),
                'Créé le' => $company->getCreatedAt()->format('d/m/Y H:i'),
                'Validé le' => $company->getValidatedAt() ? $company->getValidatedAt()->format('d/m/Y H:i') : '',
            ];
        }
        
        $csv = fopen('php://temp', 'r+');
        fwrite($csv, "\xEF\xBB\xBF"); // BOM UTF-8
        
        if (!empty($data)) {
            fputcsv($csv, array_keys($data[0]), ';');
        }
        
        foreach ($data as $row) {
            fputcsv($csv, $row, ';');
        }
        
        rewind($csv);
        $csvContent = stream_get_contents($csv);
        fclose($csv);

        // 🔹 Log admin action
        $this->auditLogService->log(
            'export_csv',
            Companies::class,
            null,
            null,
            ['count' => count($companies)],
            $this->getUser() // admin manao action
        );
        
        $response = new Response($csvContent);
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="entreprises_' . date('Y-m-d') . '.csv"');
        
        return $response;
    }

    // #[Route('/import', name: 'admin_companies_import', methods: ['GET', 'POST'])]
    // public function import(Request $request): Response
    // {
    //     if ($request->isMethod('GET')) {
    //         return $this->render('admin/companies/import.html.twig');
    //     }

    //     $file = $request->files->get('csv_file');
        
    //     if (!$file) {
    //         $this->addFlash('error', 'Veuillez sélectionner un fichier CSV.');
    //         return $this->redirectToRoute('admin_companies_import');
    //     }

    //     // Vérifier l'extension
    //     $fileName = $file->getClientOriginalName();
    //     $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
    //     if (!in_array($extension, ['csv', 'txt'])) {
    //         $this->addFlash('error', 'Format de fichier invalide. Seuls les fichiers CSV et TXT sont acceptés.');
    //         return $this->redirectToRoute('admin_companies_import');
    //     }

    //     // Vérifier la taille (max 10MB)
    //     if ($file->getSize() > 10 * 1024 * 1024) {
    //         $this->addFlash('error', 'Le fichier est trop volumineux (max 10MB).');
    //         return $this->redirectToRoute('admin_companies_import');
    //     }

    //     try {
    //         // Lire le fichier CSV
    //         $csv = array_map('str_getcsv', file($file->getPathname()));
            
    //         if (empty($csv)) {
    //             $this->addFlash('error', 'Le fichier CSV est vide.');
    //             return $this->redirectToRoute('admin_companies_import');
    //         }

    //         // Options
    //         $skipFirstRow = $request->request->getBoolean('skip_first_row', true);
    //         $autoValidate = $request->request->getBoolean('auto_validate', false);
            
    //         // Préparer les résultats
    //         $results = [
    //             'total' => 0,
    //             'success' => 0,
    //             'errors' => [],
    //             'skipped' => 0,
    //             'companies' => []
    //         ];

    //         // Commencer une transaction
    //         $this->entityManager->beginTransaction();
            
    //         $rowNumber = 0;
    //         foreach ($csv as $row) {
    //             $rowNumber++;
                
    //             // Ignorer la première ligne si demandé
    //             if ($skipFirstRow && $rowNumber === 1) {
    //                 continue;
    //             }
                
    //             // Vérifier le nombre de colonnes
    //             if (count($row) < 3) { // Au moins name, sector, email
    //                 $results['errors'][] = "Ligne $rowNumber: Format invalide (trop peu de colonnes)";
    //                 continue;
    //             }
                
    //             $results['total']++;
                
    //             // Récupérer les données
    //             $name = trim($row[0] ?? '');
    //             $sector = trim($row[1] ?? '');
    //             $email = trim($row[2] ?? '');
    //             $contactPerson = trim($row[3] ?? '');
    //             $phone = trim($row[4] ?? '');
    //             $address = trim($row[5] ?? '');
    //             $website = trim($row[6] ?? '');
                
    //             // Validation
    //             if (empty($name)) {
    //                 $results['errors'][] = "Ligne $rowNumber: Le nom de l'entreprise est obligatoire";
    //                 continue;
    //             }
                
    //             if (empty($email)) {
    //                 $results['errors'][] = "Ligne $rowNumber: L'email est obligatoire";
    //                 continue;
    //             }
                
    //             if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    //                 $results['errors'][] = "Ligne $rowNumber: Format d'email invalide: $email";
    //                 continue;
    //             }
                
    //             // Vérifier si l'email existe déjà
    //             $existingUser = $this->usersRepository->findOneBy(['email' => $email]);
    //             if ($existingUser) {
    //                 $results['skipped']++;
    //                 $results['errors'][] = "Ligne $rowNumber: Email déjà existant: $email";
    //                 continue;
    //             }
                
    //             try {
    //                 // 1. CRÉER L'UTILISATEUR
    //                 $user = new Users();
    //                 $user->setEmail($email);
                    
    //                 // Générer un mot de passe
    //                 $plainPassword = bin2hex(random_bytes(8));
    //                 $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
    //                 $user->setPassword($hashedPassword);
                    
    //                 $user->setRole('COMPANY');
    //                 $user->setStatus($autoValidate ? 'validated' : 'pending');
    //                 $user->setLanguage('de');
    //                 $user->setCreatedAt(new \DateTimeImmutable());
                    
    //                 $this->entityManager->persist($user);
                    
    //                 // 2. CRÉER L'ENTREPRISE
    //                 $company = new Companies();
    //                 $company->setUser($user);
    //                 $company->setCompanyName($name);
    //                 $company->setContactPerson($contactPerson ?: 'À définir');
    //                 $company->setPhone($phone ?: null);
    //                 $company->setAddress($address ?: null);
    //                 $company->setWebsite($website ?: null);
    //                 $company->setStatus($autoValidate ? 'validated' : 'pending');
    //                 $company->setCreatedAt(new \DateTimeImmutable());
    //                 $company->setUpdatedAt(new \DateTimeImmutable());
                    
    //                 if ($autoValidate) {
    //                     $company->setValidatedAt(new \DateTimeImmutable());
    //                 }
                    
    //                 // 3. GÉRER LE SECTEUR
    //                 if (!empty($sector)) {
    //                     $sectorEntity = $this->entityManager->getRepository(Sector::class)
    //                         ->findOneBy(['nameEn' => $sector]);
                        
    //                     if (!$sectorEntity) {
    //                         $sectorEntity = new Sector();
    //                         $sectorEntity->setNameEn($sector);
    //                         $sectorEntity->setNameDe($sector);
    //                         $sectorEntity->setNameVi($sector);
    //                         $sectorEntity->setCreatedAt(new \DateTimeImmutable());
    //                         $this->entityManager->persist($sectorEntity);
    //                     }
                        
    //                     $company->setSector($sectorEntity);
    //                 }
                    
    //                 $this->entityManager->persist($company);
                    
    //                 // Ajouter aux résultats
    //                 $results['companies'][] = [
    //                     'name' => $name,
    //                     'email' => $email,
    //                     'password' => $plainPassword,
    //                     'status' => $autoValidate ? 'validated' : 'pending'
    //                 ];
                    
    //                 $results['success']++;
                    
    //             } catch (\Exception $e) {
    //                 $results['errors'][] = "Ligne $rowNumber: Erreur lors de la création - " . $e->getMessage();
    //                 continue;
    //             }
    //         }
            
    //         // Valider la transaction
    //         $this->entityManager->flush();
    //         $this->entityManager->commit();
            
    //         // Préparer le message de succès
    //         $message = "Import terminé !<br>";
    //         $message .= "✅ <strong>{$results['success']}</strong> entreprise(s) importée(s) avec succès<br>";
            
    //         if ($results['skipped'] > 0) {
    //             $message .= "⚠️ <strong>{$results['skipped']}</strong> entreprise(s) ignorée(s) (doublons)<br>";
    //         }
            
    //         if (!empty($results['errors'])) {
    //             $message .= "❌ <strong>" . count($results['errors']) . "</strong> erreur(s)<br>";
                
    //             // Afficher les premières erreurs
    //             $errorCount = min(5, count($results['errors']));
    //             for ($i = 0; $i < $errorCount; $i++) {
    //                 $message .= "&nbsp;&nbsp;• " . $results['errors'][$i] . "<br>";
    //             }
                
    //             if (count($results['errors']) > 5) {
    //                 $message .= "&nbsp;&nbsp;... et " . (count($results['errors']) - 5) . " erreur(s) supplémentaires<br>";
    //             }
    //         }
            
    //         // Si des mots de passe ont été générés
    //         if (!empty($results['companies'])) {
    //             $message .= "<br><div class='bg-yellow-900/30 border border-yellow-700 p-4 rounded-lg mt-3'>";
    //             $message .= "<p class='text-sm font-semibold mb-2'>📧 Identifiants générés :</p>";
                
    //             foreach ($results['companies'] as $company) {
    //                 $message .= "<div class='bg-gray-900/50 p-3 rounded mb-2'>";
    //                 $message .= "<p class='text-sm'><strong class='text-blue-400'>Entreprise:</strong> {$company['name']}</p>";
    //                 $message .= "<p class='text-sm'><strong class='text-blue-400'>Email:</strong> {$company['email']}</p>";
    //                 $message .= "<p class='text-sm'><strong class='text-blue-400'>Mot de passe:</strong> <code class='bg-gray-800 px-2 py-1 rounded text-green-400'>{$company['password']}</code></p>";
    //                 $message .= "</div>";
    //             }
                
    //             $message .= "<p class='text-xs text-yellow-300 mt-2'><i class='fas fa-exclamation-triangle'></i> Les mots de passe ne seront plus visibles après cette page.</p>";
    //             $message .= "</div>";
    //         }
            
    //         $this->addFlash('success', $message);
            
    //         return $this->redirectToRoute('admin_companies_index');
            
    //     } catch (\Exception $e) {
    //         // Rollback en cas d'erreur
    //         if ($this->entityManager->getConnection()->isTransactionActive()) {
    //             $this->entityManager->rollback();
    //         }
            
    //         $this->addFlash('error', 'Erreur lors de l\'import : ' . $e->getMessage());
    //         return $this->redirectToRoute('admin_companies_import');
    //     }
    // }

    // #[Route('/download-template', name: 'admin_companies_download_template', methods: ['GET'])]
    // public function downloadTemplate(): Response
    // {
    //     // En-têtes du CSV
    //     $headers = ['name', 'sector', 'email', 'contact_person', 'phone', 'address', 'website'];
        
    //     // Exemple de données
    //     $examples = [
    //         ['TechCorp Solutions', 'Informatique', 'contact@techcorp.com', 'Jean Dupont', '+33123456789', '123 Rue de Paris', 'https://techcorp.com'],
    //         ['FinancePlus', 'Finance', 'info@financeplus.com', 'Marie Martin', '+33987654321', '456 Avenue des Champs', 'https://financeplus.com'],
    //         ['ConstructAll', 'Construction', 'contact@constructall.fr', 'Pierre Leroy', '+33234567890', '789 Boulevard Voltaire', 'https://constructall.fr']
    //     ];
        
    //     // Créer le contenu CSV
    //     $csv = fopen('php://temp', 'r+');
    //     fwrite($csv, "\xEF\xBB\xBF"); // BOM UTF-8
        
    //     // En-têtes
    //     fputcsv($csv, $headers, ';');
        
    //     // Exemples
    //     foreach ($examples as $example) {
    //         fputcsv($csv, $example, ';');
    //     }
        
    //     rewind($csv);
    //     $csvContent = stream_get_contents($csv);
    //     fclose($csv);
        
    //     $response = new Response($csvContent);
    //     $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
    //     $response->headers->set('Content-Disposition', 'attachment; filename="modele_import_entreprises.csv"');
        
    //     return $response;
    // }

    #[Route('/{id}/json', name: 'admin_companies_show', methods: ['GET'])]
    public function showJson(int $id): JsonResponse
    {
        $company = $this->companiesRepository->find($id);
        
        if (!$company) {
            return new JsonResponse(['error' => 'Entreprise non trouvée'], 404);
        }

        return new JsonResponse([
            'id' => $company->getId(),
            'name' => $company->getCompanyName(),
            'sector' => $company->getSector() ? $company->getSector()->getName() : null,
            'email' => $company->getUser()->getEmail(),
            'contactPerson' => $company->getContactPerson(),
            'phone' => $company->getPhone(),
            'website' => null,
            'address' => null,
            'description' => null,
            'status' => $company->getUser()->getStatus(),
            'activeOffersCount' => 0,
            'createdAt' => $company->getCreatedAt()->format('Y-m-d H:i:s'),
            'validatedAt' => $company->getValidatedAt() ? $company->getValidatedAt()->format('Y-m-d H:i:s') : null,
        ]);
    }

    #[Route('/{id}', name: 'admin_companies_show', methods: ['GET'])]
    public function show(int $id): Response
    {
        $company = $this->companiesRepository->find($id);
        
        if (!$company) {
            throw $this->createNotFoundException('Entreprise non trouvée');
        }

        // Amboary ity mba hamerenana ny données mitovy amin'ny index
        $companyData = [
            'id' => $company->getId(),
            'name' => $company->getCompanyName(),
            'sector' => $company->getSector() ? $company->getSector()->getName() : 'Non spécifié',
            'contactPerson' => $company->getContactPerson(),
            'phone' => $company->getPhone(),
            'email' => $company->getUser()->getEmail(),
            'status' => $company->getUser()->getStatus(),
            'createdAt' => $company->getCreatedAt(),
            'validatedAt' => $company->getValidatedAt(),
            'activeOffersCount' => 0,
        ];

        return $this->render('admin/companies/index.html.twig', [
            'companies' => [$companyData], // ✅ Hamerenana données mitovy format
            'stats' => $this->getStats(), // Milaina ny stats
            'search' => '',
            'current_status' => 'all',
        ]);
    }

    private function getStats(): array
    {
        return [
            'total' => $this->usersRepository->count(['role' => 'COMPANY']),
            'validated' => $this->usersRepository->count(['role' => 'COMPANY', 'status' => 'validated']),
            'pending' => $this->usersRepository->count(['role' => 'COMPANY', 'status' => 'pending']),
            'rejected' => $this->usersRepository->count(['role' => 'COMPANY', 'status' => 'rejected']),
            'activeOffers' => 0,
        ];
    }

    #[Route('/add', name: 'admin_companies_add', methods: ['POST'])]
    public function add(Request $request): Response
    {
        // Vérifier CSRF token
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('add_company', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_companies_index');
        }
    
        // Récupération des données
        $name = trim($request->request->get('name', ''));
        $sector = trim($request->request->get('sector', ''));
        $email = trim($request->request->get('email', ''));
        $contactPerson = trim($request->request->get('contact_person', ''));
        $phone = trim($request->request->get('phone', ''));
        $address = trim($request->request->get('address', ''));
        $website = trim($request->request->get('website', ''));
    
        // Validation
        $errors = [];
        if (empty($name)) {
            $errors[] = 'Le nom de l\'entreprise est obligatoire.';
        }
        if (empty($email)) {
            $errors[] = 'L\'email est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format d\'email invalide.';
        }
        
        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
            return $this->redirectToRoute('admin_companies_index');
        }
    
        // Vérifier si l'email existe déjà
        $existingUser = $this->usersRepository->findOneBy(['email' => $email]);
        if ($existingUser) {
            $this->addFlash('error', 'Un compte avec cet email existe déjà.');
            return $this->redirectToRoute('admin_companies_index');
        }
    
        // Variable pour stocker le password temporaire
        $plainPassword = null;
    
        try {
            // Démarrer une transaction
            $this->entityManager->beginTransaction();
    
            // 1. CRÉER L'UTILISATEUR
            $user = new Users();
            $user->setEmail($email);
            
            // Générer un mot de passe lisible
            $plainPassword = bin2hex(random_bytes(8));
            $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashedPassword);
            
            $user->setRole('COMPANY');
            $user->setStatus('pending');
            $user->setLanguage('de');
            $user->setCreatedAt(new \DateTimeImmutable());
            
            $this->entityManager->persist($user);
    
            // 2. CRÉER L'ENTREPRISE
            $company = new Companies();
            $company->setUser($user);
            $company->setCompanyName($name);
            $company->setContactPerson($contactPerson ?: 'À définir');
            $company->setPhone($phone ?: null);
            $company->setAddress($address ?: null);
            $company->setWebsite($website ?: null);
            $company->setStatus('pending');
            $company->setCreatedAt(new \DateTimeImmutable());
            $company->setUpdatedAt(new \DateTimeImmutable());
    
            // 3. GÉRER LE SECTEUR
            if (!empty($sector)) {
                $sectorEntity = $this->entityManager->getRepository(Sector::class)
                    ->findOneBy(['nameEn' => $sector]);
                
                if (!$sectorEntity) {
                    $sectorEntity = new Sector();
                    $sectorEntity->setNameEn($sector);
                    $sectorEntity->setNameDe($sector);
                    $sectorEntity->setNameVi($sector);
                    $this->entityManager->persist($sectorEntity);
                }
                
                $company->setSector($sectorEntity);
            }
    
            $this->entityManager->persist($company);
    
            // ✅ FLUSH EO ANATIN'NY TRANSACTION
            $this->entityManager->flush();
            $this->entityManager->commit();

            $this->logActionWithConsent(
                $user,                       // ilay user vao noforonina
                'created',                    // action
                null,                         // old values (tsy misy amin'ny creation)
                [
                    'email' => $user->getEmail(),
                    'role' => $user->getRole(),
                    'status' => $user->getStatus()
                ],
                null,                         // consent = null satria admin no manao action
                false                         // isUserAction = false
            );
    
            // ✅ AFFICHER LE MESSAGE AVEC LE PASSWORD
            $this->addFlash('success', "
                <div class='space-y-2'>
                    <p class='font-bold text-lg'>✅ Unternehmen erfolgreich hinzugefügt!</p>
                    <div class='bg-yellow-900/30 border border-yellow-700 p-4 rounded-lg mt-3'>
                        <p class='text-sm font-semibold mb-2'>📧 Anmeldedaten:</p>
                        <div class='bg-gray-900/50 p-3 rounded space-y-2'>
                            <p class='text-sm'><strong class='text-blue-400'>E-Mail:</strong> <span class='font-mono'>{$email}</span></p>
                            <p class='text-sm'><strong class='text-blue-400'>Passwort:</strong> <code class='bg-gray-800 px-3 py-1 rounded text-green-400 font-mono text-base'>{$plainPassword}</code></p>
                        </div>
                        <p class='text-xs text-yellow-300 mt-3 flex items-center gap-2'>
                            <i class='fas fa-exclamation-triangle'></i>
                            <span>⚠️ Bitte geben Sie diese Anmeldedaten an das Unternehmen weiter. Das Passwort wird nicht mehr sichtbar sein.</span>
                        </p>
                    </div>
                    <p class='text-sm text-black mt-2'>
                        <i class='fas fa-info-circle'></i>
                        Das Unternehmen wartet auf Validierung. Bitte validieren Sie es, damit es auf die Plattform zugreifen kann.
                    </p>
                </div>
            ");
            
        } catch (\Exception $e) {
            // Rollback en cas d'erreur
            if ($this->entityManager->getConnection()->isTransactionActive()) {
                $this->entityManager->rollback();
            }
            
            $errorMessage = 'Erreur lors de l\'ajout de l\'entreprise: ';
            
            if (str_contains($e->getMessage(), 'Integrity constraint violation')) {
                if (str_contains($e->getMessage(), 'email')) {
                    $errorMessage .= 'L\'email existe déjà ou est invalide.';
                } elseif (str_contains($e->getMessage(), 'cannot be null')) {
                    $errorMessage .= 'Un champ obligatoire n\'a pas été rempli.';
                } else {
                    $errorMessage .= 'Violation de contrainte d\'intégrité.';
                }
            } else {
                $errorMessage .= $e->getMessage();
            }
            
            $this->addFlash('error', $errorMessage);
            error_log('Erreur création entreprise: ' . $e->getMessage());
        }
    
        return $this->redirectToRoute('admin_companies_index');
    }

    #[Route('/{id}/validate', name: 'admin_companies_validate', methods: ['POST'])]
    public function validate(Request $request, int $id): Response
    {
        $company = $this->companiesRepository->find($id);
        
        if (!$company) {
            throw $this->createNotFoundException('Entreprise non trouvée');
        }

        // Vérifier CSRF
        if (!$this->isCsrfTokenValid('validate' . $id, $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_companies_index');
        }

        // Changer le status dans Users
        $user = $company->getUser();

        // 1️⃣ Mitahiry ny status taloha
        $oldStatus = $user->getStatus();

        $user->setStatus('validated');
        
        // Enregistrer la date de validation
        $company->setValidatedAt(new \DateTimeImmutable());

        $this->logActionWithConsent(
            $user,
            'validate_company',
            ['status' => $oldStatus],
            ['status' => 'validated'],
            true // raha misy consent tokony ho voarakitra
        );
        
        $this->entityManager->flush();
        
        $this->addFlash('success', 'Entreprise validée avec succès!');
        return $this->redirectToRoute('admin_companies_index');
    }
    
    #[Route('/{id}/reject', name: 'admin_companies_reject', methods: ['POST'])]
    public function reject(Request $request, int $id): Response
    {
        $company = $this->companiesRepository->find($id);
        
        if (!$company) {
            throw $this->createNotFoundException('Entreprise non trouvée');
        }

        // Vérifier CSRF
        if (!$this->isCsrfTokenValid('reject' . $id, $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_companies_index');
        }

        // Changer le status dans Users
        $user = $company->getUser();
        // 1️⃣ Mitahiry ny status taloha
        $oldStatus = $user->getStatus();

        $user->setStatus('rejected');

        $this->logActionWithConsent(
            $user,
            'rejecte_company',
            ['status' => $oldStatus],
            ['status' => 'rejected'],
            true // raha misy consent tokony ho voarakitra
        );
        
        $this->entityManager->flush();
        
        $this->addFlash('warning', 'Entreprise rejetée.');
        return $this->redirectToRoute('admin_companies_index');
    }

    #[Route('/{id}/delete', name: 'admin_companies_delete', methods: ['POST'])]
    public function delete(Request $request, int $id): Response
    {
        $company = $this->companiesRepository->find($id);
        
        if (!$company) {
            throw $this->createNotFoundException('Entreprise non trouvée');
        }

        // Vérifier CSRF
        if (!$this->isCsrfTokenValid('delete' . $id, $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_companies_index');
        }

        // Anonymiser pour RGPD
        $company->setCompanyName('Entreprise supprimée #' . $id);
        $company->setContactPerson('');
        $company->setPhone('');
        
        $user = $company->getUser();
        $oldValues = [
            'email' => $user->getEmail(),
            'status' => $user->getStatus(),
            'companyName' => $company->getCompanyName()
        ];
        $timestamp = time();
        $user->setEmail('deleted_' . $id . '_' . $timestamp . '@deleted.local');
        $user->setStatus('deleted'); // ⚠️ OVANA: Atao "deleted" fa tsy "inactive"

        $this->logActionWithConsent(
            $user,
            'delete_company',
            $oldValues,
            [
                'email' => $user->getEmail(),
                'status' => 'deleted',
                'companyName' => $company->getCompanyName()
            ],
            true
        );
        
        $this->entityManager->flush();
        
        $this->addFlash('success', 'Entreprise supprimée (anonymisée) avec succès!');
        return $this->redirectToRoute('admin_companies_index');
    }

    #[Route('/company/candidate/{id}/interest', name: 'company_candidate_interest')]
    public function showInterest(CandidateProfile $candidate, EntityManagerInterface $em): Response
    {
        // Vérifier que l'entreprise est validée
        $company = $this->getUser()->getCompany();
        
        if ($company->getStatus() !== 'validated') {
            $this->addFlash('error', 'Votre entreprise n\'est pas encore validée');
            return $this->redirectToRoute('company_dashboard');
        }
        
        // Vérifier si une demande existe déjà
        $existingInterest = $em->getRepository(InterestRequests::class)
            ->findOneBy([
                'company' => $company,
                'candidate' => $candidate
            ]);
        
        if ($existingInterest) {
            $this->addFlash('warning', 'Vous avez déjà signalé votre intérêt pour ce candidat');
            return $this->redirectToRoute('company_candidate_show', ['id' => $candidate->getId()]);
        }
        
        // Créer la demande
        $interest = new InterestRequests();
        $interest->setCompany($company);
        $interest->setCandidate($candidate);
        $interest->setStatus('sent');
        $interest->setCreatedAt(new \DateTimeImmutable());
        
        $em->persist($interest);
        $em->flush();
        
        // Envoyer une notification à l'admin
        // $this->notifyAdmin($interest);
        
        $this->addFlash('success', 'Votre intérêt a été signalé à l\'agence. Nous vous contacterons sous peu.');
        
        return $this->redirectToRoute('company_candidate_show', ['id' => $candidate->getId()]);
    }
}