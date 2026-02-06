<?php

namespace App\Entity;

use App\Repository\AuditLogsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AuditLogsRepository::class)]
#[ORM\Table(name: 'audit_logs')]
#[ORM\Index(columns: ['user_id', 'created_at'], name: 'idx_user_date')]
#[ORM\Index(columns: ['entity', 'entity_id'], name: 'idx_entity')]
#[ORM\Index(columns: ['action'], name: 'idx_action')]
class AuditLogs
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Users::class, inversedBy: 'auditLogs')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', onDelete: 'SET NULL', nullable: true)]
    private ?Users $user = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private ?string $action = null;

    #[ORM\Column(type: Types::STRING, length: 100)]
    private ?string $entity = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    private ?int $entityId = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $oldValues = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $newValues = null;

    #[ORM\Column(type: Types::STRING, length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(type: Types::STRING, length: 500, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\HasLifecycleCallbacks]
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // Getters & Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?Users
    {
        return $this->user;
    }

    public function setUser(?Users $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getAction(): ?string
    {
        return $this->action;
    }

    public function setAction(string $action): static
    {
        $this->action = $action;
        return $this;
    }

    public function getEntity(): ?string
    {
        return $this->entity;
    }

    public function setEntity(string $entity): static
    {
        $this->entity = $entity;
        return $this;
    }

    public function getEntityId(): ?int
    {
        return $this->entityId;
    }

    public function setEntityId(?int $entityId): static
    {
        $this->entityId = $entityId;
        return $this;
    }

    public function getOldValues(): ?array
    {
        return $this->oldValues;
    }

    public function setOldValues(?array $oldValues): static
    {
        $this->oldValues = $oldValues;
        return $this;
    }

    public function getNewValues(): ?array
    {
        return $this->newValues;
    }

    public function setNewValues(?array $newValues): static
    {
        $this->newValues = $newValues;
        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;
        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * Retourne le nom d'utilisateur (ou "Système" si null)
     */
    public function getUserName(): string
    {
        return $this->user ? $this->user->getEmail() : 'Système';
    }

    /**
     * Formate l'action pour affichage
     */
    public function getActionLabel(): string
    {
        return match($this->action) {
            'created' => 'Créé',
            'updated' => 'Modifié',
            'deleted' => 'Supprimé',
            'validated' => 'Validé',
            'rejected' => 'Rejeté',
            'viewed' => 'Consulté',
            'downloaded' => 'Téléchargé',
            'login' => 'Connexion',
            'logout' => 'Déconnexion',
            default => ucfirst($this->action),
        };
    }

    /**
     * ✅ NOUVEAU: Retourne l'icône FontAwesome selon l'action
     */
    public function getIcon(): string
    {
        return match($this->action) {
            'created' => 'plus',
            'updated' => 'edit',
            'deleted' => 'trash',
            'validated' => 'check',
            'rejected' => 'times',
            'viewed' => 'eye',
            'downloaded' => 'download',
            'login' => 'sign-in-alt',
            'logout' => 'sign-out-alt',
            'published' => 'paper-plane',
            'closed' => 'lock',
            'status_updated' => 'exchange-alt',
            'exported' => 'file-csv',
            default => 'circle',
        };
    }

    /**
     * ✅ NOUVEAU: Retourne la couleur selon l'action
     */
    public function getColor(): string
    {
        return match($this->action) {
            'created' => 'blue',
            'updated' => 'purple',
            'deleted' => 'red',
            'validated' => 'green',
            'rejected' => 'red',
            'viewed' => 'gray',
            'downloaded' => 'blue',
            'login' => 'green',
            'logout' => 'gray',
            'published' => 'green',
            'closed' => 'yellow',
            'status_updated' => 'purple',
            'exported' => 'green',
            default => 'gray',
        };
    }

    /**
     * ✅ NOUVEAU: Génère une description lisible de l'action
     */
    public function getDescription(): string
    {
        $entityName = $this->getEntityLabel();
        $action = $this->getActionLabel();
        
        // Si on a des valeurs anciennes/nouvelles, on peut être plus précis
        if ($this->action === 'status_updated' && $this->newValues) {
            $newStatus = $this->newValues['status'] ?? 'unknown';
            return "a changé le statut de {$entityName} à \"{$newStatus}\"";
        }
        
        return match($this->action) {
            'created' => "a créé {$entityName}",
            'updated' => "a modifié {$entityName}",
            'deleted' => "a supprimé {$entityName}",
            'validated' => "a validé {$entityName}",
            'rejected' => "a rejeté {$entityName}",
            'viewed' => "a consulté {$entityName}",
            'downloaded' => "a téléchargé {$entityName}",
            'published' => "a publié {$entityName}",
            'closed' => "a clôturé {$entityName}",
            'exported' => "a exporté {$entityName}",
            default => "{$action} {$entityName}",
        };
    }

    /**
     * ✅ NOUVEAU: Retourne un label lisible pour l'entité
     */
    private function getEntityLabel(): string
    {
        $label = match($this->entity) {
            'App\Entity\Offre' => 'une offre',
            'App\Entity\CandidateProfile' => 'un profil candidat',
            'App\Entity\Companies' => 'une entreprise',
            'App\Entity\Candidature' => 'une candidature',
            'App\Entity\InterestRequests' => 'une demande d\'intérêt',
            'App\Entity\Sector' => 'un secteur',
            'App\Entity\Users' => 'un utilisateur',
            default => 'un élément',
        };
        
        // Ajouter l'ID si disponible
        if ($this->entityId) {
            $label .= " (#{$this->entityId})";
        }
        
        return $label;
    }

    /**
     * ✅ NOUVEAU: Formatage du temps relatif
     */
    public function getTimeAgo(): string
    {
        if (!$this->createdAt) {
            return 'Date inconnue';
        }
        
        $now = new \DateTimeImmutable();
        $diff = $now->diff($this->createdAt);
        
        if ($diff->y > 0) {
            return 'Vor ' . $diff->y . ' Jahr' . ($diff->y > 1 ? 'en' : '');
        } elseif ($diff->m > 0) {
            return 'Vor ' . $diff->m . ' Monat' . ($diff->m > 1 ? 'en' : '');
        } elseif ($diff->d > 0) {
            return 'Vor ' . $diff->d . ' Tag' . ($diff->d > 1 ? 'en' : '');
        } elseif ($diff->h > 0) {
            return 'Vor ' . $diff->h . ' Stunde' . ($diff->h > 1 ? 'n' : '');
        } elseif ($diff->i > 0) {
            return 'Vor ' . $diff->i . ' Minute' . ($diff->i > 1 ? 'n' : '');
        } else {
            return 'Gerade eben';
        }
    }
}