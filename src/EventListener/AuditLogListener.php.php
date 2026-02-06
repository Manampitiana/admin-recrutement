<?php

namespace App\EventListener;

use App\Entity\CandidateProfile;
use App\Entity\Companies;
use App\Entity\InterestRequests;
use App\Entity\Users;
use App\Service\AuditLogService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;

/**
 * Écoute automatiquement les événements Doctrine pour créer des audit logs
 */
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::preUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
class AuditLogListener
{
    // Entités à auditer
    private const AUDITED_ENTITIES = [
        CandidateProfile::class,
        Companies::class,
        InterestRequests::class,
        Users::class,
    ];

    public function __construct(
        private AuditLogService $auditLogService
    ) {}

    /**
     * Appelé après la création d'une entité
     */
    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$this->shouldAudit($entity)) {
            return;
        }

        $entityName = $this->getEntityName($entity);
        $entityId = $this->getEntityId($entity);

        $this->auditLogService->logCreated(
            $entityName,
            $entityId,
            $this->extractEntityData($entity)
        );
    }

    /**
     * Appelé après la mise à jour d'une entité
     */
    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$this->shouldAudit($entity)) {
            return;
        }

        $entityName = $this->getEntityName($entity);
        $entityId = $this->getEntityId($entity);
        
        // Récupérer les changements
        $changeSet = $args->getObjectManager()
            ->getUnitOfWork()
            ->getEntityChangeSet($entity);

        $oldValues = [];
        $newValues = [];

        foreach ($changeSet as $field => $values) {
            [$oldValue, $newValue] = $values;
            $oldValues[$field] = $this->formatValue($oldValue);
            $newValues[$field] = $this->formatValue($newValue);
        }

        if (!empty($oldValues) && !empty($newValues)) {
            $this->auditLogService->logUpdated(
                $entityName,
                $entityId,
                $oldValues,
                $newValues
            );
        }
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$this->shouldAudit($entity)) {
            return;
        }

        $oldValues = [];
        $newValues = [];

        foreach ($args->getEntityChangeSet() as $field => [$old, $new]) {
            $oldValues[$field] = $this->formatValue($old);
            $newValues[$field] = $this->formatValue($new);
        }

        $this->auditLogService->logUpdated(
            $this->getEntityName($entity),
            $this->getEntityId($entity),
            $oldValues,
            $newValues
        );
    }

    /**
     * Appelé après la suppression d'une entité
     */
    public function postRemove(PostRemoveEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$this->shouldAudit($entity)) {
            return;
        }

        $entityName = $this->getEntityName($entity);
        $entityId = $this->getEntityId($entity);

        $this->auditLogService->logDeleted(
            $entityName,
            $entityId,
            $this->extractEntityData($entity)
        );
    }

    /**
     * Vérifie si l'entité doit être auditée
     */
    private function shouldAudit(object $entity): bool
    {
        foreach (self::AUDITED_ENTITIES as $auditedEntity) {
            if ($entity instanceof $auditedEntity) {
                return true;
            }
        }

        return false;
    }

    /**
     * Récupère le nom court de l'entité
     */
    private function getEntityName(object $entity): string
    {
        $reflection = new \ReflectionClass($entity);
        return $reflection->getShortName();
    }

    /**
     * Récupère l'ID de l'entité
     */
    private function getEntityId(object $entity): ?int
    {
        if (method_exists($entity, 'getId')) {
            return $entity->getId();
        }

        return null;
    }

    /**
     * Extrait les données importantes de l'entité
     */
    private function extractEntityData(object $entity): array
    {
        $data = [];

        // Pour User
        if ($entity instanceof Users) {
            $data = [
                'email' => $entity->getEmail(),
                'role' => $entity->getRole(),
                'status' => $entity->getStatus(),
            ];
        }

        // Pour CandidateProfile
        if ($entity instanceof CandidateProfile) {
            $data = [
                'first_name' => $entity->getFirstName(),
                'last_name' => $entity->getLastName(),
                'profile_status' => $entity->getProfileStatus(),
            ];
        }

        // Pour Company
        if ($entity instanceof Companies) {
            $data = [
                'company_name' => $entity->getCompanyName(),
                'contact_person' => $entity->getContactPerson(),
            ];
        }

        // Pour InterestRequest
        if ($entity instanceof InterestRequests) {
            $data = [
                'candidate_id' => $entity->getCandidate()?->getId(),
                'company_id' => $entity->getCompany()?->getId(),
                'status' => $entity->getStatus(),
            ];
        }

        return $data;
    }

    /**
     * Formate une valeur pour le stockage
     */
    private function formatValue($value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_object($value) && method_exists($value, 'getId')) {
            return sprintf('%s#%d', $this->getEntityName($value), $value->getId());
        }

        if (is_object($value)) {
            return get_class($value);
        }

        return $value;
    }
}