<?php

namespace App\Entity;

use App\Repository\LegalContentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LegalContentRepository::class)]
#[ORM\Table(name: 'legal_contents')]
#[ORM\HasLifecycleCallbacks]
class LegalContent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Type de page légale
     * - mentions_legales (DE uniquement)
     * - privacy_policy (DE/VI/EN)
     * - terms_conditions (DE uniquement)
     * - cookies (DE/VI/EN)
     */
    #[ORM\Column(length: 50)]
    private ?string $type = null;

    #[ORM\Column(length: 10, options: ['default' => 'v1.0'])]
    private ?string $version = 'v1.0';

    /**
     * Langue du contenu
     */
    #[ORM\Column(length: 2)]
    private ?string $language = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $content = null;

    #[ORM\Column]
    private ?bool $isActive = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Users $updatedBy = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

  
    // Getters & Setters
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        // Validation des types autorisés
        $allowedTypes = ['mentions_legales', 'privacy_policy', 'terms_conditions', 'cookies'];
        if (!in_array($type, $allowedTypes)) {
            throw new \InvalidArgumentException("Type '{$type}' non autorisé");
        }
        
        $this->type = $type;
        return $this;
    }

    
    // Getter ho string
    public function getVersion(): ?string
    {
        return $this->version;
    }

    // Setter ho string
    public function setVersion(string $version): static
    {
        $this->version = $version;
        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(string $language): static
    {
        // Validation selon le type
        $this->validateLanguageForType($language);
        
        $this->language = $language;
        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;
        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getUpdatedBy(): ?Users
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(?Users $updatedBy): static
    {
        $this->updatedBy = $updatedBy;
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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }


    /**
     * Valide que la langue est autorisée pour ce type de contenu
     */
    private function validateLanguageForType(string $language): void
    {
        // mentions_legales et terms_conditions → DE uniquement
        if (in_array($this->type, ['mentions_legales', 'terms_conditions'])) {
            if ($language !== 'de') {
                throw new \InvalidArgumentException(
                    "Le type '{$this->type}' n'accepte que la langue 'de'"
                );
            }
        }
        
        // privacy_policy et cookies → DE/VI/EN
        if (in_array($this->type, ['privacy_policy', 'cookies'])) {
            if (!in_array($language, ['de', 'vi', 'en'])) {
                throw new \InvalidArgumentException(
                    "Le type '{$this->type}' n'accepte que les langues 'de', 'vi', 'en'"
                );
            }
        }
    }

    /**
     * Retourne le nom du type traduit
     */
    public function getTypeLabel(): string
    {
        return match($this->type) {
            'mentions_legales' => 'Mentions Légales',
            'privacy_policy' => 'Politique de Confidentialité',
            'terms_conditions' => 'Conditions Générales',
            'cookies' => 'Politique des Cookies',
            default => $this->type,
        };
    }

    /**
     * Retourne le nom de la langue
     */
    public function getLanguageLabel(): string
    {
        return match($this->language) {
            'de' => 'Allemand',
            'vi' => 'Vietnamien',
            'en' => 'Anglais',
            default => $this->language,
        };
    }
}