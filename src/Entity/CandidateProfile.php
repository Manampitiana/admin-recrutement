<?php

namespace App\Entity;

use App\Repository\CandidateProfileRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CandidateProfileRepository::class)]
#[ORM\Table(name: 'candidate_profile')]
#[ORM\HasLifecycleCallbacks]
class CandidateProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'candidateProfile', targetEntity: Users::class, cascade: ['persist'])]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    private ?Users $user = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lastName = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $birthDate = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Choice(choices: ['male', 'female', 'other'])]
    private ?string $gender = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $nationality = 'Vietnam';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $residence = 'Vietnam';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\OneToOne(mappedBy: 'candidateProfile', targetEntity: CandidateContacts::class, cascade: ['persist', 'remove'])]
    private ?CandidateContacts $contacts = null;

    #[ORM\OneToOne(mappedBy: 'candidateProfile', targetEntity: CandidateProfessionalPreferences::class, cascade: ['persist', 'remove'])]
    private ?CandidateProfessionalPreferences $professionalPreference = null;

    #[ORM\OneToOne(mappedBy: 'candidateProfile', targetEntity: CandidateQualifications::class, cascade: ['persist', 'remove'])]
    private ?CandidateQualifications $qualifications = null;

    /**
     * @var Collection<int, CandidateLanguage>
     */
    #[ORM\OneToMany(targetEntity: CandidateLanguage::class, mappedBy: 'candidateProfile', cascade: ['persist', 'remove'])]
    private Collection $languages;

    /**
     * @var Collection<int, CandidateDocument>
     */
    #[ORM\OneToMany(targetEntity: CandidateDocument::class, mappedBy: 'candidateProfile', cascade: ['persist', 'remove'])]
    private Collection $documents;

    /**
     * @var Collection<int, InterestRequests>
     */
    #[ORM\OneToMany(targetEntity: InterestRequests::class, mappedBy: 'candidate', cascade: ['persist', 'remove'])]
    private Collection $interestRequests;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->languages = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->interestRequests = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function updateTimestamps(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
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

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName;
        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName;
        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getBirthDate(): ?\DateTimeInterface
    {
        return $this->birthDate;
    }

    public function setBirthDate(?\DateTimeInterface $birthDate): static
    {
        $this->birthDate = $birthDate;
        return $this;
    }

    public function getAge(): ?int
    {
        if (!$this->birthDate) {
            return null;
        }
        
        $now = new \DateTime();
        $interval = $now->diff($this->birthDate);
        return $interval->y;
    }

    public function getGender(): ?string
    {
        return $this->gender;
    }

    public function setGender(?string $gender): static
    {
        $this->gender = $gender;
        return $this;
    }

    public function getNationality(): ?string
    {
        return $this->nationality;
    }

    public function setNationality(?string $nationality): static
    {
        $this->nationality = $nationality;
        return $this;
    }

    public function getResidence(): ?string
    {
        return $this->residence;
    }

    public function setResidence(?string $residence): static
    {
        $this->residence = $residence;
        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;
        return $this;
    }

    public function getContacts(): ?CandidateContacts
    {
        return $this->contacts;
    }

    public function setContacts(?CandidateContacts $contacts): static
    {
        if ($contacts === null && $this->contacts !== null) {
            $this->contacts->setCandidateProfile(null);
        }

        if ($contacts !== null && $contacts->getCandidateProfile() !== $this) {
            $contacts->setCandidateProfile($this);
        }

        $this->contacts = $contacts;
        return $this;
    }

    public function getProfessionalPreference(): ?CandidateProfessionalPreferences
    {
        return $this->professionalPreference;
    }

    public function setProfessionalPreference(?CandidateProfessionalPreferences $professionalPreference): static
    {
        if ($professionalPreference === null && $this->professionalPreference !== null) {
            $this->professionalPreference->setCandidateProfile(null);
        }

        if ($professionalPreference !== null && $professionalPreference->getCandidateProfile() !== $this) {
            $professionalPreference->setCandidateProfile($this);
        }

        $this->professionalPreference = $professionalPreference;
        return $this;
    }

    public function getQualifications(): ?CandidateQualifications
    {
        return $this->qualifications;
    }

    public function setQualifications(?CandidateQualifications $qualifications): static
    {
        if ($qualifications === null && $this->qualifications !== null) {
            $this->qualifications->setCandidateProfile(null);
        }

        if ($qualifications !== null && $qualifications->getCandidateProfile() !== $this) {
            $qualifications->setCandidateProfile($this);
        }

        $this->qualifications = $qualifications;
        return $this;
    }

    /**
     * @return Collection<int, CandidateLanguage>
     */
    public function getLanguages(): Collection
    {
        return $this->languages;
    }

    public function addLanguage(CandidateLanguage $language): static
    {
        if (!$this->languages->contains($language)) {
            $this->languages->add($language);
            $language->setCandidateProfile($this);
        }

        return $this;
    }

    public function removeLanguage(CandidateLanguage $language): static
    {
        if ($this->languages->removeElement($language)) {
            if ($language->getCandidateProfile() === $this) {
                $language->setCandidateProfile(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CandidateDocument>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    // ✅ CORRECTION: setCandidateProfile (tsy setCandidate)
    public function addDocument(CandidateDocument $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setCandidateProfile($this);
        }

        return $this;
    }

    // ✅ CORRECTION: getCandidateProfile/setCandidateProfile
    public function removeDocument(CandidateDocument $document): static
    {
        if ($this->documents->removeElement($document)) {
            if ($document->getCandidateProfile() === $this) {
                $document->setCandidateProfile(null);
            }
        }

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
            $interestRequest->setCandidate($this);
        }

        return $this;
    }

    public function removeInterestRequest(InterestRequests $interestRequest): static
    {
        if ($this->interestRequests->removeElement($interestRequest)) {
            if ($interestRequest->getCandidate() === $this) {
                $interestRequest->setCandidate(null);
            }
        }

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

    public function __toString(): string
    {
        return $this->getFullName() ?: 'Profil Candidat';
    }
}