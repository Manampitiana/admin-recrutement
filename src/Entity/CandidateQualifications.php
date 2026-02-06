<?php

namespace App\Entity;

use App\Repository\CandidateQualificationsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CandidateQualificationsRepository::class)]
#[ORM\Table(name: 'candidate_qualifications')]
class CandidateQualifications
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'qualifications', targetEntity: CandidateProfile::class)]
    #[ORM\JoinColumn(name: 'candidate_id', referencedColumnName: 'id', nullable: false)]
    private ?CandidateProfile $candidateProfile = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $educationLevel = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $vocationalTraining = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $workExperience = null;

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

    public function getEducationLevel(): ?string
    {
        return $this->educationLevel;
    }

    public function setEducationLevel(?string $educationLevel): static
    {
        $this->educationLevel = $educationLevel;
        return $this;
    }

    public function getVocationalTraining(): ?string
    {
        return $this->vocationalTraining;
    }

    public function setVocationalTraining(?string $vocationalTraining): static
    {
        $this->vocationalTraining = $vocationalTraining;
        return $this;
    }

    public function getWorkExperience(): ?string
    {
        return $this->workExperience;
    }

    public function setWorkExperience(?string $workExperience): static
    {
        $this->workExperience = $workExperience;
        return $this;
    }
}