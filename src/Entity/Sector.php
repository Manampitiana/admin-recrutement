<?php

namespace App\Entity;

use App\Repository\SectorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SectorRepository::class)]
#[ORM\Table(name: 'sectors')]
class Sector
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nameDe = null;

    #[ORM\Column(length: 255)]
    private ?string $nameEn = null;

    #[ORM\Column(length: 255)]
    private ?string $nameVi = null;

    /**
     * @var Collection<int, CandidateProfessionalPreferences>
     */
    #[ORM\OneToMany(targetEntity: CandidateProfessionalPreferences::class, mappedBy: 'sector')]
    private Collection $candidateProfessionalPreferences;

    /**
     * @var Collection<int, Companies>
     */
    #[ORM\OneToMany(targetEntity: Companies::class, mappedBy: 'sector')]
    private Collection $companies;

    public function __construct()
    {
        $this->candidateProfessionalPreferences = new ArrayCollection();
        $this->companies = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNameDe(): ?string
    {
        return $this->nameDe;
    }

    public function setNameDe(string $nameDe): static
    {
        $this->nameDe = $nameDe;
        return $this;
    }

    public function getNameEn(): ?string
    {
        return $this->nameEn;
    }

    public function setNameEn(string $nameEn): static
    {
        $this->nameEn = $nameEn;
        return $this;
    }

    public function getNameVi(): ?string
    {
        return $this->nameVi;
    }

    public function setNameVi(string $nameVi): static
    {
        $this->nameVi = $nameVi;
        return $this;
    }

    /**
     * @return Collection<int, CandidateProfessionalPreferences>
     */
    public function getCandidateProfessionalPreferences(): Collection
    {
        return $this->candidateProfessionalPreferences;
    }

    public function addCandidateProfessionalPreference(CandidateProfessionalPreferences $pref): static
    {
        if (!$this->candidateProfessionalPreferences->contains($pref)) {
            $this->candidateProfessionalPreferences->add($pref);
            $pref->setSector($this);
        }
        return $this;
    }

    public function removeCandidateProfessionalPreference(CandidateProfessionalPreferences $pref): static
    {
        if ($this->candidateProfessionalPreferences->removeElement($pref)) {
            if ($pref->getSector() === $this) {
                $pref->setSector(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, Companies>
     */
    public function getCompanies(): Collection
    {
        return $this->companies;
    }

    public function addCompany(Companies $company): static
    {
        if (!$this->companies->contains($company)) {
            $this->companies->add($company);
            $company->setSector($this);
        }
        return $this;
    }

    public function removeCompany(Companies $company): static
    {
        if ($this->companies->removeElement($company)) {
            if ($company->getSector() === $this) {
                $company->setSector(null);
            }
        }
        return $this;
    }

    /**
     * Get sector name based on locale
     */
    public function getName(?string $locale = 'en'): ?string
    {
        return match($locale) {
            'de' => $this->nameDe,
            'vi' => $this->nameVi,
            default => $this->nameEn,
        };
    }

    public function __toString(): string
    {
        return $this->nameEn ?? '';
    }
}