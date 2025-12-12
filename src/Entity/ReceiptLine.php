<?php

namespace App\Entity;

use App\Repository\ReceiptLineRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReceiptLineRepository::class)]
class ReceiptLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false)]
    private Receipt $receipt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Location $location;

    #[ORM\Column(type: 'integer')]
    private int $qty = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lotNumber = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $expirationDate = null;

    public function getId(): ?int { return $this->id; }

    public function getReceipt(): Receipt { return $this->receipt; }
    public function setReceipt(Receipt $receipt): static { $this->receipt = $receipt; return $this; }

    public function getProduct(): Product { return $this->product; }
    public function setProduct(Product $product): static { $this->product = $product; return $this; }

    public function getLocation(): Location { return $this->location; }
    public function setLocation(Location $location): static { $this->location = $location; return $this; }

    public function getQty(): int { return $this->qty; }
    public function setQty(int $qty): static { $this->qty = $qty; return $this; }

    public function getLotNumber(): ?string { return $this->lotNumber; }
    public function setLotNumber(?string $lotNumber): static { $this->lotNumber = $lotNumber; return $this; }

    public function getExpirationDate(): ?\DateTimeImmutable { return $this->expirationDate; }
    public function setExpirationDate(?\DateTimeImmutable $expirationDate): static { $this->expirationDate = $expirationDate; return $this; }
}
