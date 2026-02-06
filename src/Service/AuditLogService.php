<?php

namespace App\Service;

use App\Entity\AuditLogs;
use App\Entity\Users;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

class AuditLogService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private RequestStack $requestStack,
        private Security $security
    ) {}

    /**
     * Enregistre une action dans l'audit log
     */
    public function log(
        string $action,
        string $entity,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Users $user = null
    ): AuditLogs {
        $auditLog = new AuditLogs();

    
        
        // Utilisateur (celui connecté ou celui passé en paramètre)
        $currentUser = $user ?? $this->security->getUser();
        if ($currentUser instanceof Users) {
            $auditLog->setUser($currentUser);
        }

        // Action et entité
        $auditLog->setAction($action);
        $auditLog->setEntity($entity);
        $auditLog->setEntityId($entityId);

        // Valeurs avant/après
        if ($oldValues) {
            $auditLog->setOldValues($this->sanitizeData($oldValues));
        }
        if ($newValues) {
            $auditLog->setNewValues($this->sanitizeData($newValues));
        }

        // Informations de la requête
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $auditLog->setIpAddress($request->getClientIp());
            $auditLog->setUserAgent($request->headers->get('User-Agent'));
        }

        $auditLog->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($auditLog);
        $this->entityManager->flush();

        return $auditLog;
    }

    /**
     * Log de création
     */
    public function logCreated(string $entity, int $entityId, array $newValues, ?Users $user = null): AuditLogs
    {
        return $this->log('created', $entity, $entityId, null, $newValues, $user);
    }

    /**
     * Log de modification
     */
    public function logUpdated(string $entity, int $entityId, array $oldValues, array $newValues, ?Users $user = null): AuditLogs
    {
        return $this->log('updated', $entity, $entityId, $oldValues, $newValues, $user);
    }

    /**
     * Log de suppression
     */
    public function logDeleted(string $entity, int $entityId, array $oldValues, ?Users $user = null): AuditLogs
    {
        return $this->log('deleted', $entity, $entityId, $oldValues, null, $user);
    }

    /**
     * Log de validation
     */
    public function logValidated(string $entity, int $entityId, ?Users $user = null): AuditLogs
    {
        return $this->log('validated', $entity, $entityId, null, null, $user);
    }

    /**
     * Log de rejet
     */
    public function logRejected(string $entity, int $entityId, ?Users $user = null): AuditLogs
    {
        return $this->log('rejected', $entity, $entityId, null, null, $user);
    }

    /**
     * Log de consultation
     */
    public function logViewed(string $entity, int $entityId, ?Users $user = null): AuditLogs
    {
        return $this->log('viewed', $entity, $entityId, null, null, $user);
    }

    /**
     * Log de téléchargement
     */
    public function logDownloaded(string $entity, int $entityId, ?Users $user = null): AuditLogs
    {
        return $this->log('downloaded', $entity, $entityId, null, null, $user);
    }

    /**
     * Log de connexion
     */
    public function logLogin(Users $user): AuditLogs
    {
        return $this->log('login', 'Users', $user->getId(), null, null, $user);
    }

    /**
     * Log de déconnexion
     */
    public function logLogout(Users $user): AuditLogs
    {
        return $this->log('logout', 'Users', $user->getId(), null, null, $user);
    }

    /**
     * Nettoie les données sensibles avant l'enregistrement
     */
    private function sanitizeData(array $data): array
    {
        $sensitiveKeys = ['password', 'token', 'secret', 'api_key'];
        
        foreach ($data as $key => $value) {
            // Masquer les données sensibles
            if (is_string($key) && $this->isSensitiveKey($key, $sensitiveKeys)) {
                $data[$key] = '***MASKED***';
            }
            
            // Traiter récursivement les tableaux
            if (is_array($value)) {
                $data[$key] = $this->sanitizeData($value);
            }
        }

        return $data;
    }

    /**
     * Vérifie si une clé est sensible
     */
    private function isSensitiveKey(string $key, array $sensitiveKeys): bool
    {
        $lowerKey = strtolower($key);
        foreach ($sensitiveKeys as $sensitiveKey) {
            if (str_contains($lowerKey, $sensitiveKey)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Extrait les changements entre deux tableaux de données
     */
    public function extractChanges(array $oldData, array $newData): array
    {
        $changes = [
            'old' => [],
            'new' => []
        ];

        foreach ($newData as $key => $newValue) {
            $oldValue = $oldData[$key] ?? null;
            
            if ($oldValue !== $newValue) {
                $changes['old'][$key] = $oldValue;
                $changes['new'][$key] = $newValue;
            }
        }

        return $changes;
    }
}