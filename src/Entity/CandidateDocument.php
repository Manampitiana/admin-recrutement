<?php

namespace App\Entity;

use App\Repository\CandidateDocumentRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CandidateDocumentRepository::class)]
#[ORM\Table(name: 'candidate_documents')]
class CandidateDocument
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $document_type = null;

    #[ORM\Column(length: 255)]
    private ?string $file_path = null;

    #[ORM\Column(length: 255)]
    private ?string $mime_type = null;

    #[ORM\Column(length: 255)]
    private ?string $file_size = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    // ✅ CORRECTION: mappedBy dans CandidateProfile = 'candidateProfile'
    #[ORM\ManyToOne(targetEntity: CandidateProfile::class, inversedBy: 'documents')]
    #[ORM\JoinColumn(name: 'candidate_id', referencedColumnName: 'id', nullable: false)]
    private ?CandidateProfile $candidateProfile = null;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDocumentType(): ?string
    {
        return $this->document_type;
    }

    public function setDocumentType(string $document_type): static
    {
        $this->document_type = $document_type;
        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->file_path;
    }

    public function setFilePath(string $file_path): static
    {
        $this->file_path = $file_path;
        return $this;
    }

    public function getMimeType(): ?string
    {
        return $this->mime_type;
    }

    public function setMimeType(string $mime_type): static
    {
        $this->mime_type = $mime_type;
        return $this;
    }

    public function getFileSize(): ?string
    {
        return $this->file_size;
    }

    public function setFileSize(string $file_size): static
    {
        $this->file_size = $file_size;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;
        return $this;
    }

    // ✅ CORRECTION: getCandidateProfile/setCandidateProfile
    public function getCandidateProfile(): ?CandidateProfile
    {
        return $this->candidateProfile;
    }

    public function setCandidateProfile(?CandidateProfile $candidateProfile): static
    {
        $this->candidateProfile = $candidateProfile;
        return $this;
    }
}