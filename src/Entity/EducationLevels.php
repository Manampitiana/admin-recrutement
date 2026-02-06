<?php

namespace App\Entity;

use App\Repository\EducationLevelsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EducationLevelsRepository::class)]
class EducationLevels
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $label_vi = null;

    #[ORM\Column(length: 255)]
    private ?string $label_en = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabelVi(): ?string
    {
        return $this->label_vi;
    }

    public function setLabelVi(string $label_vi): static
    {
        $this->label_vi = $label_vi;

        return $this;
    }

    public function getLabelEn(): ?string
    {
        return $this->label_en;
    }

    public function setLabelEn(string $label_en): static
    {
        $this->label_en = $label_en;

        return $this;
    }
}
