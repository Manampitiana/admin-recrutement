<?php

namespace App\Service;

use App\Entity\Consents;
use App\Entity\Users;
use App\Repository\ConsentsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ConsentService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ConsentsRepository $consentRepository,
        private RequestStack $requestStack,
        private AuditLogService $auditLogService
    ) {}

    /**
     * Enregistre un consentement
     */
    public function recordConsent(
        Users $user,
        string $consentType,
        bool $accepted
    ): Consents {
        $consent = new Consents();
        $consent->setUser($user);
        $consent->setConsentType($consentType);
        $consent->setAccepted($accepted);

        // Capturer IP et User-Agent
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $consent->setIpAddress($request->getClientIp());
            $consent->setUserAgent($request->headers->get('User-Agent'));
        }

        $this->entityManager->persist($consent);
        $this->entityManager->flush();

        // Log dans l'audit
        $this->auditLogService->logCreated(
            'Consents',
            $consent->getId(),
            [
                'consent_type' => $consentType,
                'accepted' => $accepted,
                'ip_address' => $consent->getIpAddress()
            ],
            $user
        );

        return $consent;
    }

    /**
     * Enregistre plusieurs consentements en une fois
     */
    public function recordMultipleConsents(Users $user, array $consents): array
    {
        $savedConsents = [];

        foreach ($consents as $consentType => $accepted) {
            $savedConsents[] = $this->recordConsent($user, $consentType, $accepted);
        }

        return $savedConsents;
    }

    /**
     * Enregistre tous les consentements obligatoires lors de l'inscription
     */
    public function recordRegistrationConsents(Users $user): array
    {
        $requiredConsents = [
            Consents::TYPE_PRIVACY_POLICY => true,
            Consents::TYPE_DATA_PROCESSING => true,
            Consents::TYPE_DATA_TRANSMISSION => true,
        ];

        return $this->recordMultipleConsents($user, $requiredConsents);
    }

    /**
     * Vérifie si l'utilisateur a tous les consentements requis
     */
    public function hasAllRequiredConsents(Users $user): bool
    {
        return $this->consentRepository->hasUserAcceptedAllRequired($user);
    }

    /**
     * Récupère les consentements manquants pour un utilisateur
     */
    public function getMissingConsents(Users $user): array
    {
        $requiredConsents = [
            Consents::TYPE_PRIVACY_POLICY,
            Consents::TYPE_DATA_PROCESSING,
            Consents::TYPE_DATA_TRANSMISSION,
        ];

        $missing = [];

        foreach ($requiredConsents as $consentType) {
            if (!$this->consentRepository->hasUserAcceptedConsent($user, $consentType)) {
                $missing[] = $consentType;
            }
        }

        return $missing;
    }

    /**
     * Récupère tous les consentements d'un utilisateur avec leur statut
     */
    public function getUserConsentsStatus(Users $user): array
    {
        $allTypes = Consents::getConsentTypes();
        $status = [];

        foreach ($allTypes as $type) {
            $latestConsent = $this->consentRepository->getLatestConsentByType($user, $type);
            
            $status[$type] = [
                'type' => $type,
                'label' => (new Consents())->getConsentTypeLabel(),
                'accepted' => $latestConsent ? $latestConsent->isAccepted() : false,
                'date' => $latestConsent ? $latestConsent->getCreatedAt() : null,
                'required' => in_array($type, [
                    Consents::TYPE_PRIVACY_POLICY,
                    Consents::TYPE_DATA_PROCESSING,
                    Consents::TYPE_DATA_TRANSMISSION,
                ])
            ];
        }

        return $status;
    }

    /**
     * Retire le consentement (RGPD - droit de retrait)
     */
    public function withdrawConsent(Users $user, string $consentType): Consents
    {
        return $this->recordConsent($user, $consentType, false);
    }

    /**
     * Exporte tous les consentements d'un utilisateur (RGPD - droit d'accès)
     */
    public function exportUserConsents(Users $user): array
    {
        $consents = $this->consentRepository->findByUser($user);
        
        $export = [];
        foreach ($consents as $consent) {
            $export[] = [
                'type' => $consent->getConsentType(),
                'type_label' => $consent->getConsentTypeLabel(),
                'accepted' => $consent->isAccepted(),
                'ip_address' => $consent->getIpAddress(),
                'date' => $consent->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return $export;
    }

    /**
     * Vérifie si un utilisateur peut accéder à la plateforme
     */
    public function canAccessPlatform(Users $user): bool
    {
        // L'utilisateur doit avoir accepté tous les consentements obligatoires
        if (!$this->hasAllRequiredConsents($user)) {
            return false;
        }

        // Vérifier que le compte est validé (pour les candidats)
        if ($user->getRole() === 'CANDIDATE' && $user->getStatus() !== 'validated') {
            return false;
        }

        // Vérifier que l'entreprise est validée
        if ($user->getRole() === 'COMPANY' && $user->getStatus() !== 'validated') {
            return false;
        }

        return true;
    }

    /**
     * Statistiques globales des consentements
     */
    public function getGlobalStatistics(): array
    {
        return $this->consentRepository->getConsentStatistics();
    }
}