<?php

namespace App\Entity;

use App\Repository\GDPRRequestsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GDPRRequestsRepository::class)]
#[ORM\Table(name: 'gdpr_requests')]
#[ORM\HasLifecycleCallbacks]
class GDPRRequests
{
    // Types de demande (constants pour éviter les erreurs)
    public const TYPE_ACCESS = 'access';        // Droit d'accès (Article 15)
    public const TYPE_DELETION = 'deletion';    // Droit à l'effacement (Article 17)
    public const TYPE_MODIFICATION = 'modification'; // Droit de rectification (Article 16)
    public const TYPE_PORTABILITY = 'portability';   // Droit à la portabilité (Article 20)
    public const TYPE_OBJECTION = 'objection';  // Droit d'opposition (Article 21)
    public const TYPE_LIMITATION = 'limitation'; // Droit à la limitation (Article 18)
    
    // Statuts
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $requestId = null; // Identifiant unique (ex: GDPR-2026-001)

    // Relation directe avec User (obligatoire)
    #[ORM\ManyToOne(targetEntity: Users::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    private ?Users $user = null;

    // Relation optionnelle avec CandidateProfile (pour référence)
    #[ORM\ManyToOne(targetEntity: CandidateProfile::class)]
    #[ORM\JoinColumn(name: 'candidate_profile_id', referencedColumnName: 'id', nullable: true)]
    private ?CandidateProfile $candidateProfile = null;

    // Relation optionnelle avec Companies (pour référence)
    #[ORM\ManyToOne(targetEntity: Companies::class)]
    #[ORM\JoinColumn(name: 'company_id', referencedColumnName: 'id', nullable: true)]
    private ?Companies $company = null;

    #[ORM\Column(length: 50)]
    private ?string $requestType = null;

    #[ORM\Column(length: 50)]
    private ?string $status = self::STATUS_PENDING;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $requestDetails = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $dataProcessed = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $adminResponse = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $requestDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $processedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $deadline = null;

    #[ORM\ManyToOne(targetEntity: Users::class)]
    #[ORM\JoinColumn(name: 'processed_by', referencedColumnName: 'id', nullable: true)]
    private ?Users $processedBy = null; // Admin qui a traité la demande

    #[ORM\Column(type: Types::STRING, length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private ?bool $isUrgent = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private ?bool $requiresVerification = false;

    public function __construct()
    {
        $this->requestDate = new \DateTimeImmutable();
        $this->deadline = (new \DateTimeImmutable())->modify('+30 days');
        $this->generateRequestId();
    }

    #[ORM\PrePersist]
    public function generateRequestId(): void
    {
        if (!$this->requestId) {
            $year = date('Y');
            $prefix = 'GDPR-' . $year . '-';
            
            // Générer un ID unique (vous pouvez ajuster la logique)
            $this->requestId = uniqid($prefix);
        }
    }

    // ======================
    // GETTERS & SETTERS
    // ======================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function setRequestId(string $requestId): static
    {
        $this->requestId = $requestId;
        return $this;
    }

    public function getUser(): ?Users
    {
        return $this->user;
    }

    public function setUser(?Users $user): static
    {
        $this->user = $user;
        
        // Mettre à jour les relations profil/entreprise
        if ($user && $user->getRole() === 'CANDIDATE') {
            $this->candidateProfile = $user->getCandidateProfile();
            $this->company = null;
        } elseif ($user && $user->getRole() === 'COMPANY') {
            $this->company = $user->getCompany();
            $this->candidateProfile = null;
        }
        
        return $this;
    }

    public function getCandidateProfile(): ?CandidateProfile
    {
        return $this->candidateProfile;
    }

    public function setCandidateProfile(?CandidateProfile $candidateProfile): static
    {
        $this->candidateProfile = $candidateProfile;
        return $this;
    }

    public function getCompany(): ?Companies
    {
        return $this->company;
    }

    public function setCompany(?Companies $company): static
    {
        $this->company = $company;
        return $this;
    }

    public function getRequestType(): ?string
    {
        return $this->requestType;
    }

    public function setRequestType(string $requestType): static
    {
        // Validation du type
        $allowedTypes = [
            self::TYPE_ACCESS,
            self::TYPE_DELETION,
            self::TYPE_MODIFICATION,
            self::TYPE_PORTABILITY,
            self::TYPE_OBJECTION,
            self::TYPE_LIMITATION
        ];
        
        if (!in_array($requestType, $allowedTypes)) {
            throw new \InvalidArgumentException("Type de demande invalide: $requestType");
        }
        
        $this->requestType = $requestType;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $allowedStatuses = [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING,
            self::STATUS_COMPLETED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED
        ];
        
        if (!in_array($status, $allowedStatuses)) {
            throw new \InvalidArgumentException("Statut invalide: $status");
        }
        
        $this->status = $status;
        
        // Si le statut passe à 'completed' ou 'rejected', enregistrer la date
        if (in_array($status, [self::STATUS_COMPLETED, self::STATUS_REJECTED]) && !$this->processedAt) {
            $this->processedAt = new \DateTimeImmutable();
        }
        
        return $this;
    }

    public function getRequestDetails(): ?string
    {
        return $this->requestDetails;
    }

    public function setRequestDetails(?string $requestDetails): static
    {
        $this->requestDetails = $requestDetails;
        return $this;
    }

    public function getDataProcessed(): ?array
    {
        return $this->dataProcessed;
    }

    public function setDataProcessed(?array $dataProcessed): static
    {
        $this->dataProcessed = $dataProcessed;
        return $this;
    }

    public function getAdminResponse(): ?string
    {
        return $this->adminResponse;
    }

    public function setAdminResponse(?string $adminResponse): static
    {
        $this->adminResponse = $adminResponse;
        return $this;
    }

    public function getRequestDate(): ?\DateTimeImmutable
    {
        return $this->requestDate;
    }

    public function setRequestDate(\DateTimeImmutable $requestDate): static
    {
        $this->requestDate = $requestDate;
        return $this;
    }

    public function getProcessedAt(): ?\DateTimeImmutable
    {
        return $this->processedAt;
    }

    public function setProcessedAt(?\DateTimeImmutable $processedAt): static
    {
        $this->processedAt = $processedAt;
        return $this;
    }

    public function getDeadline(): ?\DateTimeImmutable
    {
        return $this->deadline;
    }

    public function setDeadline(?\DateTimeImmutable $deadline): static
    {
        $this->deadline = $deadline;
        return $this;
    }

    public function getProcessedBy(): ?Users
    {
        return $this->processedBy;
    }

    public function setProcessedBy(?Users $processedBy): static
    {
        $this->processedBy = $processedBy;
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

    public function isUrgent(): ?bool
    {
        return $this->isUrgent;
    }

    public function setIsUrgent(bool $isUrgent): static
    {
        $this->isUrgent = $isUrgent;
        return $this;
    }

    public function isRequiresVerification(): ?bool
    {
        return $this->requiresVerification;
    }

    public function setRequiresVerification(bool $requiresVerification): static
    {
        $this->requiresVerification = $requiresVerification;
        return $this;
    }

    // ======================
    // MÉTHODES UTILITAIRES
    // ======================

    /**
     * Vérifie si la demande est en retard
     */
    public function isOverdue(): bool
    {
        if (!$this->deadline) {
            return false;
        }
        
        $now = new \DateTimeImmutable();
        return $this->deadline < $now && $this->status === self::STATUS_PENDING;
    }

    /**
     * Calcule le nombre de jours restants
     */
    public function getDaysRemaining(): int
    {
        if (!$this->deadline) {
            return 30; // Valeur par défaut
        }
        
        $now = new \DateTimeImmutable();
        $interval = $now->diff($this->deadline);
        
        return (int) $interval->format('%r%a'); // Retourne négatif si dépassé
    }

    /**
     * Retourne le label du type de demande
     */
    public function getRequestTypeLabel(): string
    {
        return match($this->requestType) {
            self::TYPE_ACCESS => 'Droit d\'accès',
            self::TYPE_DELETION => 'Droit à l\'effacement',
            self::TYPE_MODIFICATION => 'Droit de rectification',
            self::TYPE_PORTABILITY => 'Droit à la portabilité',
            self::TYPE_OBJECTION => 'Droit d\'opposition',
            self::TYPE_LIMITATION => 'Droit à la limitation',
            default => $this->requestType,
        };
    }

    /**
     * Retourne le label du statut
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'En attente',
            self::STATUS_PROCESSING => 'En cours',
            self::STATUS_COMPLETED => 'Traité',
            self::STATUS_REJECTED => 'Rejeté',
            self::STATUS_CANCELLED => 'Annulé',
            default => $this->status,
        };
    }

    /**
     * Retourne la classe CSS pour le statut
     */
    public function getStatusClass(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_PROCESSING => 'info',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_REJECTED => 'danger',
            self::STATUS_CANCELLED => 'secondary',
            default => 'light',
        };
    }

    /**
     * Marque la demande comme traitée
     */
    public function markAsCompleted(?string $response = null, ?Users $processedBy = null): static
    {
        $this->status = self::STATUS_COMPLETED;
        $this->processedAt = new \DateTimeImmutable();
        
        if ($response) {
            $this->adminResponse = $response;
        }
        
        if ($processedBy) {
            $this->processedBy = $processedBy;
        }
        
        return $this;
    }

    /**
     * Marque la demande comme rejetée
     */
    public function markAsRejected(?string $reason = null, ?Users $processedBy = null): static
    {
        $this->status = self::STATUS_REJECTED;
        $this->processedAt = new \DateTimeImmutable();
        
        if ($reason) {
            $this->adminResponse = $reason;
        }
        
        if ($processedBy) {
            $this->processedBy = $processedBy;
        }
        
        return $this;
    }
}