<?php

namespace App\Entity;

use App\Repository\ConsentsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConsentsRepository::class)]
#[ORM\Table(name: 'consents')]
#[ORM\Index(columns: ['user_id', 'consent_type'], name: 'idx_user_consent_type')]
class Consents
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Users::class, inversedBy: 'consents')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    private ?Users $user = null;

    #[ORM\Column(type: Types::STRING, length: 100)]
    private ?string $consentType = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $accepted = false;

    #[ORM\Column(type: Types::STRING, length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(type: Types::STRING, length: 500, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    // Types de consentements possibles
    public const TYPE_PRIVACY_POLICY = 'privacy_policy';
    public const TYPE_DATA_PROCESSING = 'data_processing';
    public const TYPE_DATA_TRANSMISSION = 'data_transmission_via_agency';
    public const TYPE_COOKIES = 'cookies';
    public const TYPE_TERMS_CONDITIONS = 'terms_and_conditions';

    public function __construct()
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

    public function getConsentType(): ?string
    {
        return $this->consentType;
    }

    public function setConsentType(string $consentType): static
    {
        $this->consentType = $consentType;
        return $this;
    }

    public function isAccepted(): bool
    {
        return $this->accepted;
    }

    public function setAccepted(bool $accepted): static
    {
        $this->accepted = $accepted;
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
     * Retourne le label du type de consentement
     */
    public function getConsentTypeLabel(): string
    {
        return match($this->consentType) {
            self::TYPE_PRIVACY_POLICY => 'Politique de confidentialité',
            self::TYPE_DATA_PROCESSING => 'Traitement des données',
            self::TYPE_DATA_TRANSMISSION => 'Transmission des données via l\'agence',
            self::TYPE_COOKIES => 'Cookies',
            self::TYPE_TERMS_CONDITIONS => 'Conditions générales',
            default => $this->consentType,
        };
    }

    /**
     * Liste tous les types de consentements disponibles
     */
    public static function getConsentTypes(): array
    {
        return [
            self::TYPE_PRIVACY_POLICY,
            self::TYPE_DATA_PROCESSING,
            self::TYPE_DATA_TRANSMISSION,
            self::TYPE_COOKIES,
            self::TYPE_TERMS_CONDITIONS,
        ];
    }
}