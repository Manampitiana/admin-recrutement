<?php

namespace App\Entity;

use App\Repository\CompaniesRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CompaniesRepository::class)]
#[ORM\Table(name: 'companies')]
#[ORM\HasLifecycleCallbacks]
class Companies
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Users::class, inversedBy: 'companies')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    private ?Users $user = null;

    #[ORM\Column(length: 255)]
    private ?string $companyName = null;

    // ✅ AJOUT: Alias pour compatibilité avec le contrôleur
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $contactPerson = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $phone = null;

    #[ORM\ManyToOne(targetEntity: Sector::class, inversedBy: 'companies')]
    #[ORM\JoinColumn(name: 'sector_id', referencedColumnName: 'id', nullable: true)]
    private ?Sector $sector = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, InterestRequests>
     */
    #[ORM\OneToMany(targetEntity: InterestRequests::class, mappedBy: 'company', cascade: ['persist', 'remove'])]
    private Collection $interestRequests;

    // ✅ AJOUT: Champs manquants pour le contrôleur
    // #[ORM\Column(length: 180, unique: true)]
    // private ?string $email = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $address = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    // ✅ AJOUT: Champ status avec valeurs: pending, validated, rejected, inactive
    #[ORM\Column(length: 20, options: ['default' => 'pending'])]
    private string $status = 'pending';

    // ✅ AJOUT: Relation avec JobOffer si nécessaire
    // #[ORM\OneToMany(mappedBy: 'company', targetEntity: JobOffer::class)]
    // private Collection $jobOffers;


    /**
     * @var Collection<int, Offre>
     */
    #[ORM\OneToMany(mappedBy: 'company', targetEntity: Offre::class)]
    private Collection $offres;

    public function __construct()
    {
        $this->interestRequests = new ArrayCollection();
        $this->offres = new ArrayCollection(); 
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ✅ AJOUT: Lifecycle Callback pour updatedAt
    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @return Collection<int, Offre>
     */
    public function getOffres(): Collection
    {
        return $this->offres;
    }

    public function addOffre(Offre $offre): static
    {
        if (!$this->offres->contains($offre)) {
            $this->offres->add($offre);
            $offre->setCompany($this);
        }
        return $this;
    }

    public function removeOffre(Offre $offre): static
    {
        if ($this->offres->removeElement($offre)) {
            if ($offre->getCompany() === $this) {
                $offre->setCompany(null);
            }
        }
        return $this;
    }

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

    // ✅ MODIFICATION: Getter/Setter pour name (compatibilité)
    public function getName(): ?string
    {
        return $this->name ?? $this->companyName;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        // Synchroniser avec companyName si nécessaire
        if (empty($this->companyName)) {
            $this->companyName = $name;
        }
        return $this;
    }

    public function getCompanyName(): ?string
    {
        return $this->companyName;
    }

    public function setCompanyName(string $companyName): static
    {
        $this->companyName = $companyName;
        // Synchroniser avec name si nécessaire
        if (empty($this->name)) {
            $this->name = $companyName;
        }
        return $this;
    }

    public function getContactPerson(): ?string
    {
        return $this->contactPerson;
    }

    public function setContactPerson(string $contactPerson): static
    {
        $this->contactPerson = $contactPerson;
        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;
        return $this;
    }

    public function getSector(): ?Sector
    {
        return $this->sector;
    }

    public function setSector(?Sector $sector): static
    {
        $this->sector = $sector;
        return $this;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function setValidatedAt(?\DateTimeImmutable $validatedAt): static
    {
        $this->validatedAt = $validatedAt;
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
     * @return Collection<int, InterestRequests>
     */
    public function getInterestRequests(): Collection
    {
        return $this->interestRequests;
    }

    public function addInterestRequest(InterestRequests $interestRequest): static
    {
        if (!$this->interestRequests->contains($interestRequest)) {
            $this->interestRequests->add($interestRequest);
            $interestRequest->setCompany($this);
        }
        return $this;
    }

    public function removeInterestRequest(InterestRequests $interestRequest): static
    {
        if ($this->interestRequests->removeElement($interestRequest)) {
            if ($interestRequest->getCompany() === $this) {
                $interestRequest->setCompany(null);
            }
        }
        return $this;
    }

    // ✅ AJOUT: Getters et Setters pour les nouveaux champs
    public function getEmail(): ?string
    {
        // Maka avy amin'ny user
        return $this->user?->getEmail();
    }

    // public function setEmail(string $email): static
    // {
    //     $this->email = $email;
    //     return $this;
    // }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;
        return $this;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): static
    {
        $this->website = $website;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        
        // Mettre à jour validatedAt si le statut devient 'validated'
        if ($status === 'validated' && $this->validatedAt === null) {
            $this->validatedAt = new \DateTimeImmutable();
        }
        
        return $this;
    }

    public function isValidated(): bool
    {
        return $this->status === 'validated' || $this->validatedAt !== null;
    }

    // ✅ AJOUT: Méthode pour obtenir le nom du secteur
    public function getSectorName(): ?string
    {
        return $this->sector?->getName();
    }

    // ✅ AJOUT: Méthode pour obtenir l'email de l'utilisateur associé
    public function getUserEmail(): ?string
    {
        return $this->user?->getEmail();
    }

    // ✅ AJOUT: Méthode pour compter les offres d'emploi (si relation existe)
    public function getJobOffersCount(): int
    {
        return $this->offres->count();
    }

    public function __toString(): string
    {
        return $this->getName() ?? $this->companyName ?? '';
    }
}