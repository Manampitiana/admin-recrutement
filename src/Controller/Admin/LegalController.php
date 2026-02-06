<?php

namespace App\Controller\Admin;

use App\Entity\GDPRRequests;
use App\Entity\LegalContent;
use App\Form\LegalContentType;
use App\Repository\ConsentsRepository;
use App\Repository\GDPRRequestsRepository;
use App\Repository\LegalContentRepository;
use App\Repository\UsersRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;

#[Route('/admin/legal')]
#[IsGranted('ROLE_ADMIN')]
final class LegalController extends AbstractController
{
    public function __construct(
        private LegalContentRepository $legalContentRepo,
        private ConsentsRepository $consentsRepo,
        private EntityManagerInterface $entityManager,
        private GDPRRequestsRepository $gdprRequestsRepo
    ) {}

    /**
     * 📋 Page principale - Vue d'ensemble légale
     */
    #[Route('/', name: 'admin_legal_index')]
    public function index(): Response
    {
        // ======================
        // 📊 STATS RÉELLES
        // ======================
        $languages = $this->legalContentRepo->getAvailableLanguages();

        $stats = [
            'total_consents' => $this->consentsRepo->count(['accepted' => true]),
            'gdpr_requests'  => $this->gdprRequestsRepo->countByStatus(GDPRRequests::STATUS_PENDING),
            'languages'      => $languages ? strtoupper(implode(' / ', $languages)) : '—',
            'last_update'    => ($last = $this->legalContentRepo->getLastUpdated())
                ? $last->format('d/m/Y')
                : '—'
        ];

        // ======================
        // 📄 DOCUMENTS DB
        // ======================
        $contents = $this->legalContentRepo->getDocumentsGroupedByType();
        
        // Manangona ny fiteny isan-karazana isaky ny type
        $languagesByType = [];
        $documents = [];
        
        foreach ($contents as $content) {
            $type = $content->getType();
            $lang = $content->getLanguage();
            
            // Manangona ny fiteny
            if (!isset($languagesByType[$type])) {
                $languagesByType[$type] = [];
            }
            if (!in_array($lang, $languagesByType[$type])) {
                $languagesByType[$type][] = $lang;
            }
            
            // Mamorona/mamerina ny document
            if (!isset($documents[$type])) {
                $documents[$type] = [
                    'name' => $content->getTypeLabel(),
                    'description' => $content->getTitle(),
                    'type' => $type,
                    'version' => $content->getVersion(),
                    'last_modified' => $content->getUpdatedAt()?->format('d/m/Y'),
                    'languages' => [],
                    'has_translations' => false,
                    'can_translate' => false, // Nouveau: si on peut traduire
                    'missing_languages' => [], // Nouveau: langues manquantes
                    'id' => $content->getId(),
                ];
            }
        }
        
        // Fenoina ny languages sy has_translations
        foreach ($documents as $type => &$doc) {
            if (isset($languagesByType[$type])) {
                $doc['languages'] = $languagesByType[$type];
                $doc['has_translations'] = count($languagesByType[$type]) > 1;
                
                // Déterminer si on peut traduire et quelles langues manquent
                $translationInfo = $this->getTranslationInfo($type, $languagesByType[$type]);
                $doc['can_translate'] = $translationInfo['can_translate'];
                $doc['missing_languages'] = $translationInfo['missing_languages'];
                $doc['available_languages'] = $translationInfo['available_languages'];
            }
        }
        unset($doc);

        return $this->render('admin/legal/index.html.twig', [
            'stats' => $stats,
            'documents' => array_values($documents),
            'page_title' => 'Inhalt, Rechtliche und Compliance'
        ]);
    }

    private function getTranslationInfo(string $type, array $existingLanguages): array
    {
        // Définir les langues autorisées par type
        $allowedLanguages = match($type) {
            'mentions_legales' => ['de'],
            'terms_conditions' => ['de'],
            'privacy_policy' => ['de', 'vi', 'en'],
            'cookies' => ['de', 'vi', 'en'],
            default => [],
        };
        
        // Calculer les langues manquantes
        $missingLanguages = array_diff($allowedLanguages, $existingLanguages);
        
        return [
            'can_translate' => !empty($missingLanguages),
            'missing_languages' => $missingLanguages,
            'available_languages' => $allowedLanguages,
            'current_languages' => $existingLanguages,
        ];
    }

    
   #[Route('/new', name: 'admin_legal_new')]
    public function new(Request $request): Response
    {
        $legal = new LegalContent();
        // Ataovy null ny version mba tsy hisy default
        $legal->setVersion('');
        
        $form = $this->createForm(LegalContentType::class, $legal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Raha tsy misy version voasoratra, dia calcul automatique
            if (!$legal->getVersion() || trim($legal->getVersion()) === '') {
                $nextVersion = $this->getNextVersionForType($legal->getType());
                $legal->setVersion($nextVersion);
            }
            
            $legal->setIsActive(true);
            $legal->setCreatedAt(new \DateTimeImmutable());
            $legal->setUpdatedAt(new \DateTimeImmutable());
            $legal->setUpdatedBy($this->getUser());

            $this->entityManager->persist($legal);
            $this->entityManager->flush();

            $this->addFlash('success', 'Document légal créé avec version ' . $legal->getVersion());
            return $this->redirectToRoute('admin_legal_index');
        }

        return $this->render('admin/legal/new.html.twig', [
            'form' => $form->createView(),
            'page_title' => 'Neues rechtliches Dokument erstellen',
        ]);
    }

    /**
     * Calculer la prochaine version pour un type
     */
    private function getNextVersionForType(string $type): string
    {
        // Maka ny version ambony indrindra amin'ny type
        $maxVersion = $this->legalContentRepo->createQueryBuilder('l')
            ->select('MAX(l.version) as max_version')
            ->where('l.type = :type')
            ->setParameter('type', $type)
            ->getQuery()
            ->getSingleScalarResult();
        
        // Raha tsy misy version teo aloha
        if (!$maxVersion) {
            return 'v1.0';
        }
        
        // Increment version
        return $this->incrementVersion($maxVersion);
    }

    private function incrementVersion(string $currentVersion): string
    {
        // Esory ny 'v' raha misy
        if (str_starts_with($currentVersion, 'v')) {
            $currentVersion = substr($currentVersion, 1);
        }
        
        $parts = explode('.', $currentVersion);
        $major = (int)($parts[0] ?? 0);
        $minor = (int)($parts[1] ?? 0);
        
        // Increment minor
        $minor++;
        
        // Raha minor >= 10, increment major
        if ($minor >= 10) {
            $major++;
            $minor = 0;
        }
        
        return 'v' . $major . '.' . $minor;
    }

    /**
     * 📥 Export CSV des consentements
     */
    #[Route('/consent/export', name: 'public_legal_consent_export')]
    #[IsGranted('ROLE_ADMIN')]
    public function exportConsents(): Response
    {
        $consents = $this->consentsRepo->findAll();
        
        $csv = fopen('php://temp', 'r+');
        fwrite($csv, "\xEF\xBB\xBF"); // BOM UTF-8
        
        // En-têtes
        fputcsv($csv, [
            'ID',
            'Benutzer',
            'E-Mail',
            'Zustimmungstyp',
            'Akzeptiert',
            'IP-Adresse',
            'Datum'
        ], ';');
        
        // Données
        foreach ($consents as $consent) {
            $user = $consent->getUser();
            fputcsv($csv, [
                $consent->getId(),
                $user ? $user->getEmail() : 'N/A',
                $user ? $user->getEmail() : 'N/A',
                $consent->getConsentType(),
                $consent->isAccepted() ? 'Ja' : 'Nein',
                $consent->getIpAddress() ?? 'N/A',
                $consent->getCreatedAt()->format('d/m/Y H:i:s'),
            ], ';');
        }
        
        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);
        
        $response = new Response($content);
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="zustimmungen_' . date('Y-m-d') . '.csv"');
        
        return $response;
    }
    
    /**
     * 🗑️ Anonymiser un utilisateur (Droit à l'oubli)
     */
    #[Route('/privacy/anonymize', name: 'public_legal_anonymize', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function anonymizeUser(Request $request, UsersRepository $usersRepo): JsonResponse
    {
        $identifier = $request->request->get('user_identifier');
        
        if (!$identifier) {
            return $this->json([
                'success' => false,
                'message' => 'Benutzer-ID oder E-Mail erforderlich'
            ], 400);
        }
        
        // Chercher l'utilisateur
        $user = $usersRepo->findOneBy(['email' => $identifier]);
        
        if (!$user && is_numeric($identifier)) {
            $user = $usersRepo->find((int)$identifier);
        }
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Benutzer nicht gefunden'
            ], 404);
        }
        
        // ========================================
        // ANONYMISATION RGPD
        // ========================================
        
        try {
            // 1. Anonymiser email
            $user->setEmail('anonymized_' . uniqid() . '@deleted.local');
            
            // 2. Changer statut
            $user->setStatus('deleted');
            
            // 3. Supprimer données personnelles du profil candidat
            if ($user->getRole() === 'CANDIDATE') {
                $profile = $user->getCandidateProfile();
                if ($profile) {
                    $profile->setFirstName('ANONYME');
                    $profile->setLastName('SUPPRIMÉ');
                    $profile->setProfilePhoto(null);
                    
                    // Supprimer contact
                    $contact = $profile->getContact();
                    if ($contact) {
                        $contact->setPhone('000000000');
                        $contact->setWhatsapp(null);
                    }
                }
            }
            
            // 4. Log de l'action
            // TODO: Ajouter dans audit_logs
            
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'message' => 'Benutzer erfolgreich anonymisiert',
                'user_id' => $user->getId()
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Fehler bei der Anonymisierung: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * 📤 Exporter les données d'un utilisateur (Art. 20 RGPD)
     */
    #[Route('/privacy/export', name: 'public_legal_export', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function exportUserData(Request $request, UsersRepository $usersRepo): Response
    {
        $identifier = $request->request->get('user_identifier');
        
        if (!$identifier) {
            $this->addFlash('error', 'Benutzer-ID oder E-Mail erforderlich');
            return $this->redirectToRoute('admin_legal_index');
        }
        
        // Chercher l'utilisateur
        $user = $usersRepo->findOneBy(['email' => $identifier]);
        
        if (!$user && is_numeric($identifier)) {
            $user = $usersRepo->find((int)$identifier);
        }
        
        if (!$user) {
            $this->addFlash('error', 'Benutzer nicht gefunden');
            return $this->redirectToRoute('admin_legal_index');
        }
        
        // ========================================
        // COLLECTE DES DONNÉES
        // ========================================
        
        $userData = [
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'role' => $user->getRole(),
                'status' => $user->getStatus(),
                'language' => $user->getLanguage(),
                'created_at' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
            ]
        ];
        
        // Données candidat
        if ($user->getRole() === 'CANDIDATE' && $user->getCandidateProfile()) {
            $profile = $user->getCandidateProfile();
            $userData['candidate_profile'] = [
                'Prénom' => $profile?->getFirstName(),
                'Nom' => $profile?->getLastName(),
                'Date de naissance' => $profile?->getBirthDate()?->format('d/m/Y'),
                'Gender' => $profile->getGender(),
                'nationality' => $profile->getNationality(),
                // 'residence_country' => $profile->getResidenceCountry(),
            ];
            
            if ($profile->getContacts()) {
                $userData['contact'] = [
                    'phone' => $profile->getContacts()->getPhone(),
                    'whatsapp' => $profile->getContacts()->getWhatsapp(),
                ];
            }
        }
        
        // Données entreprise
        if ($user->getRole() === 'COMPANY') {
            $companies = $user->getCompanies();
            
            if (!$companies->isEmpty()) {
                // Maka ny voalohany amin'ny collection
                $company = $companies->first();
                
                $userData['company'] = [
                    'company_name' => $company->getCompanyName(),
                    'contact_person' => $company->getContactPerson(),
                    'phone' => $company->getPhone(),
                ];
            }
        }
        
        // Consentements
        $consents = $this->consentsRepo->findBy(['user' => $user]);
        $userData['consents'] = array_map(function($consent) {
            return [
                'type' => $consent->getConsentType(),
                'accepted' => $consent->isAccepted(),
                'ip_address' => $consent->getIpAddress(),
                'date' => $consent->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }, $consents);
        
        // ========================================
        // EXPORT JSON
        // ========================================
        
        $jsonContent = json_encode($userData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        $response = new Response($jsonContent);
        $response->headers->set('Content-Type', 'application/json');
        $response->headers->set('Content-Disposition', 'attachment; filename="user_data_' . $user->getId() . '_' . date('Y-m-d') . '.json"');
        
        return $response;
    }
    
    /**
     * 🌍 Traduire un document
     */
    #[Route('/document/{type}/translate', name: 'admin_legal_translate')]
    public function translateDocument(string $type, Request $request): Response
    {
        // Vérifier si le type peut être traduit
        $translatableTypes = ['privacy_policy', 'cookies'];
        if (!in_array($type, $translatableTypes)) {
            $this->addFlash('error', 'Ce type de document ne peut pas être traduit');
            return $this->redirectToRoute('admin_legal_index');
        }
        
        // Créer un nouveau document avec le type pré-rempli
        $legal = new LegalContent();
        $legal->setType($type);
        
        // Déterminer la version actuelle de ce type
        $currentVersion = $this->legalContentRepo->createQueryBuilder('l')
            ->select('l.version')
            ->where('l.type = :type')
            ->andWhere('l.isActive = true')
            ->setParameter('type', $type)
            ->orderBy('l.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        
        if ($currentVersion) {
            $legal->setVersion($currentVersion['version']);
        } else {
            $legal->setVersion('v1.0');
        }
        
        // Créer le formulaire avec les données pré-remplies
        $form = $this->createForm(LegalContentType::class, $legal);
        
        // Si on a soumis le formulaire
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $legal->setIsActive(true);
            $legal->setCreatedAt(new \DateTimeImmutable());
            $legal->setUpdatedAt(new \DateTimeImmutable());
            $legal->setUpdatedBy($this->getUser());

            $this->entityManager->persist($legal);
            $this->entityManager->flush();

            $this->addFlash('success', 'Traduction créée avec succès (version ' . $legal->getVersion() . ')');
            return $this->redirectToRoute('admin_legal_index');
        }
        
        return $this->render('admin/legal/translate.html.twig', [
            'form' => $form->createView(),
            'page_title' => 'Traduire le document',
            'document_type' => $type,
            'current_version' => $legal->getVersion(),
        ]);
    }
    
    /**
     * ✏️ Éditer un document
     */
   #[Route('/{id}/edit', name: 'admin_legal_edit')]
    public function edit(
        LegalContent $legalContent,
        Request $request
    ): Response {
        $form = $this->createForm(LegalContentType::class, $legalContent);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Récupérer la version actuelle
            $currentVersion = $legalContent->getVersion();
            
            // Demander si on veut incrémenter la version
            $shouldIncrement = $request->request->get('increment_version', false);
            
            if ($shouldIncrement) {
                $newVersion = $this->incrementVersion($currentVersion);
                $legalContent->setVersion($newVersion);
            }
            
            $legalContent->setUpdatedBy($this->getUser());
            $this->entityManager->flush();

            $this->addFlash('success', 'Document mis à jour avec succès' . 
                ($shouldIncrement ? ' (version: ' . $legalContent->getVersion() . ')' : ''));
            
            return $this->redirectToRoute('admin_legal_index');
        }

        return $this->render('admin/legal/edit.html.twig', [
            'form' => $form->createView(),
            'legal_content' => $legalContent,
            'page_title' => 'Rechtliches Dokument bearbeiten'
        ]);
    }
    
    // ========================================
    // HELPER METHODS
    // ========================================
    
    /**
     * Vérifie si un type de document a des traductions
     */
    private function hasTranslations(string $type): bool
    {
        $count = $this->legalContentRepo->count(['type' => $type]);
        return $count > 1;
    }
}