<?php

namespace App\Entity;

use App\Repository\CandidateProfessionalPreferencesRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CandidateProfessionalPreferencesRepository::class)]
#[ORM\Table(name: 'candidate_professional_preferences')]
class CandidateProfessionalPreferences
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'professionalPreference', targetEntity: CandidateProfile::class)]
    #[ORM\JoinColumn(name: 'candidate_id', referencedColumnName: 'id', nullable: false)]
    private ?CandidateProfile $candidateProfile = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $searchType = null;

    // ✅ CORRECTION: inversedBy: 'candidateProfessionalPreferences' ajouté
    #[ORM\ManyToOne(targetEntity: Sector::class, inversedBy: 'candidateProfessionalPreferences')]
    #[ORM\JoinColumn(name: 'sector_id', referencedColumnName: 'id', nullable: true)]
    private ?Sector $sector = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getSearchType(): ?string
    {
        return $this->searchType;
    }

    public function setSearchType(?string $searchType): static
    {
        $this->searchType = $searchType;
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
}