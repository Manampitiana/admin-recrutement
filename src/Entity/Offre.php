<?php

namespace App\Entity;

use App\Repository\OffreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OffreRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Offre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le titre est obligatoire")]
    #[Assert\Length(min: 5, max: 255, minMessage: "Le titre doit faire au moins {{ limit }} caractères", maxMessage: "Le titre ne peut pas dépasser {{ limit }} caractères")]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: "La description est obligatoire")]
    private ?string $description = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "Le type de contrat est obligatoire")]
    private ?string $typeContrat = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le lieu est obligatoire")]
    private ?string $lieu = null;

    #[ORM\Column(length: 100, unique: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 50)]
    private string $statut = 'brouillon'; // brouillon, publiée, clôturée

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $vues = 0;

    // Relation avec Candidature
    #[ORM\OneToMany(mappedBy: 'offre', targetEntity: Candidature::class, cascade: ['persist', 'remove'])]
    private Collection $candidatures;

    // Relation avec Companies
    #[ORM\ManyToOne(targetEntity: Companies::class, inversedBy: 'offres')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "L'entreprise est obligatoire")]
    private ?Companies $company = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private array $secteurs = [];

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private array $competencesRequises = [];

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $exigences = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $avantages = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $salaireMin = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $salaireMax = null;

    #[ORM\Column(length: 10)]
    private string $devise = 'EUR';

    #[ORM\Column(nullable: true)]
    private ?bool $teletravailPossible = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $experienceRequise = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $niveauEtude = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->generateReference();
        $this->candidatures = new ArrayCollection();
    }

    // ==========================
    // Lifecycle Callbacks
    // ==========================
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        if (empty($this->reference)) {
            $this->generateReference();
        }

        if ($this->statut === 'publiée' && !$this->publishedAt) {
            $this->publishedAt = new \DateTimeImmutable();
        }
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        if ($this->statut === 'publiée' && !$this->publishedAt) {
            $this->publishedAt = new \DateTimeImmutable();
        }
    }

    private function generateReference(): void
    {
        $this->reference = 'JOB-' . date('Y') . '-' . random_int(100, 999);
    }

    // ==========================
    // Getters & Setters
    // ==========================
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getTypeContrat(): ?string
    {
        return $this->typeContrat;
    }

    public function setTypeContrat(string $typeContrat): static
    {
        $this->typeContrat = $typeContrat;
        return $this;
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(string $lieu): static
    {
        $this->lieu = $lieu;
        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;
        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?\DateTimeImmutable $publishedAt): static
    {
        $this->publishedAt = $publishedAt;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function getVues(): int
    {
        return $this->vues;
    }

    public function setVues(int $vues): static
    {
        $this->vues = $vues;
        return $this;
    }

    public function incrementVues(): static
    {
        $this->vues++;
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

    public function getSecteurs(): array
    {
        return $this->secteurs;
    }

    public function setSecteurs(array $secteurs): static
    {
        $this->secteurs = $secteurs;
        return $this;
    }

    public function addSecteur(string $secteur): static
    {
        if (!in_array($secteur, $this->secteurs, true)) {
            $this->secteurs[] = $secteur;
        }
        return $this;
    }

    public function removeSecteur(string $secteur): static
    {
        $key = array_search($secteur, $this->secteurs, true);
        if ($key !== false) {
            unset($this->secteurs[$key]);
            $this->secteurs = array_values($this->secteurs);
        }
        return $this;
    }

    public function getCompetencesRequises(): array
    {
        return $this->competencesRequises;
    }

    public function setCompetencesRequises(array $competencesRequises): static
    {
        $this->competencesRequises = $competencesRequises;
        return $this;
    }

    public function addCompetenceRequise(string $competence): static
    {
        if (!in_array($competence, $this->competencesRequises, true)) {
            $this->competencesRequises[] = $competence;
        }
        return $this;
    }

    public function removeCompetenceRequise(string $competence): static
    {
        $key = array_search($competence, $this->competencesRequises, true);
        if ($key !== false) {
            unset($this->competencesRequises[$key]);
            $this->competencesRequises = array_values($this->competencesRequises);
        }
        return $this;
    }

    public function getExigences(): ?string
    {
        return $this->exigences;
    }

    public function setExigences(?string $exigences): static
    {
        $this->exigences = $exigences;
        return $this;
    }

    public function getAvantages(): ?string
    {
        return $this->avantages;
    }

    public function setAvantages(?string $avantages): static
    {
        $this->avantages = $avantages;
        return $this;
    }

    public function getSalaireMin(): ?string
    {
        return $this->salaireMin;
    }

    public function setSalaireMin(?string $salaireMin): static
    {
        $this->salaireMin = $salaireMin;
        return $this;
    }

    public function getSalaireMax(): ?string
    {
        return $this->salaireMax;
    }

    public function setSalaireMax(?string $salaireMax): static
    {
        $this->salaireMax = $salaireMax;
        return $this;
    }

    public function getDevise(): string
    {
        return $this->devise;
    }

    public function setDevise(string $devise): static
    {
        $this->devise = $devise;
        return $this;
    }

    public function isTeletravailPossible(): ?bool
    {
        return $this->teletravailPossible;
    }

    public function setTeletravailPossible(?bool $teletravailPossible): static
    {
        $this->teletravailPossible = $teletravailPossible;
        return $this;
    }

    public function getExperienceRequise(): ?int
    {
        return $this->experienceRequise;
    }

    public function setExperienceRequise(?int $experienceRequise): static
    {
        $this->experienceRequise = $experienceRequise;
        return $this;
    }

    public function getNiveauEtude(): ?string
    {
        return $this->niveauEtude;
    }

    public function setNiveauEtude(?string $niveauEtude): static
    {
        $this->niveauEtude = $niveauEtude;
        return $this;
    }

    // ==========================
    // Candidature Relation Methods
    // ==========================
    public function getCandidatures(): Collection
    {
        return $this->candidatures;
    }

    public function addCandidature(Candidature $candidature): static
    {
        if (!$this->candidatures->contains($candidature)) {
            $this->candidatures->add($candidature);
            $candidature->setOffre($this);
        }
        return $this;
    }

    public function removeCandidature(Candidature $candidature): static
    {
        if ($this->candidatures->removeElement($candidature)) {
            if ($candidature->getOffre() === $this) {
                $candidature->setOffre(null);
            }
        }
        return $this;
    }

    // ==========================
    // Utility Methods
    // ==========================
    public function isExpired(): bool
    {
        return $this->expiresAt ? $this->expiresAt < new \DateTimeImmutable() : false;
    }

    public function isActive(): bool
    {
        return $this->statut === 'publiée' && !$this->isExpired();
    }

    public function getDaysUntilExpiration(): ?int
    {
        if (!$this->expiresAt) {
            return null;
        }
        return (int) (new \DateTimeImmutable())->diff($this->expiresAt)->format('%r%a');
    }

    public function __toString(): string
    {
        return $this->titre . ' (' . $this->reference . ')';
    }
}
