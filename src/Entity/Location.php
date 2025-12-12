<?php

namespace App\Entity;

use App\Repository\LocationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LocationRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Location
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $zone = null;

    #[ORM\Column(length: 255)]
    private ?string $rowCode = null;

    #[ORM\Column(length: 255)]
    private ?string $rack = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cell = null;

    #[ORM\Column(length: 255)]
    private ?string $fullCode = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Warehouse $warehouse = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    // ========= Lifecycle Hooks =========

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;

        $this->updateFullCode();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
        $this->updateFullCode();
    }

    // ========= Full Code Generator =========

    private function updateFullCode(): void
    {
        $parts = [
            $this->zone ?? '',
            $this->rowCode ?? '',
            $this->rack ?? '',
        ];

        if ($this->cell) {
            $parts[] = $this->cell;
        }

        $this->fullCode = implode('/', $parts);
    }

    // ========= Getters / Setters =========

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getZone(): ?string
    {
        return $this->zone;
    }

    public function setZone(string $zone): static
    {
        $this->zone = $zone;
        return $this;
    }

    public function getRowCode(): ?string
    {
        return $this->rowCode;
    }

    public function setRowCode(string $rowCode): static
    {
        $this->rowCode = $rowCode;
        return $this;
    }

    public function getRack(): ?string
    {
        return $this->rack;
    }

    public function setRack(string $rack): static
    {
        $this->rack = $rack;
        return $this;
    }

    public function getCell(): ?string
    {
        return $this->cell;
    }

    public function setCell(?string $cell): static
    {
        $this->cell = $cell;
        return $this;
    }

    public function getFullCode(): ?string
    {
        return $this->fullCode;
    }

    public function getWarehouse(): ?Warehouse
    {
        return $this->warehouse;
    }

    public function setWarehouse(?Warehouse $warehouse): static
    {
        $this->warehouse = $warehouse;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
