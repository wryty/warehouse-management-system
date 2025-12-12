<?php
namespace App\Entity;

use App\Repository\StockRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StockRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(name: "stock")]
class Stock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // партия относится к товару
    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    // и к конкретной локации
    #[ORM\ManyToOne(targetEntity: Location::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Location $location;

    #[ORM\Column(type: "integer")]
    private int $quantity = 0;

    #[ORM\Column(type: "integer")]
    private int $reservedQuantity = 0;

    #[ORM\Column(length: 128, nullable: true)]
    private ?string $lotNumber = null;

    #[ORM\Column(type: "datetime_immutable")]
    private ?\DateTimeImmutable $receivedAt = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $expirationDate = null;

    #[ORM\Column(type: "datetime_immutable")]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: "datetime_immutable", nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    // lifecycle
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        if ($this->receivedAt === null) {
            $this->receivedAt = $now;
        }
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getReservedQuantity(): int
    {
        return $this->reservedQuantity;
    }

    public function setReservedQuantity(int $reservedQuantity): static
    {
        $this->reservedQuantity = $reservedQuantity;
        return $this;
    }

    public function getAvailableQuantity(): int
    {
        return $this->quantity - $this->reservedQuantity;
    }

    public function reserve(int $qty): static
    {
        $this->reservedQuantity += $qty;
        return $this;
    }

    public function unreserve(int $qty): static
    {
        $this->reservedQuantity -= $qty;
        return $this;
    }


    // getters / setters
    public function getId(): ?int { return $this->id; }

    public function getProduct(): Product { return $this->product; }
    public function setProduct(Product $product): static { $this->product = $product; return $this; }

    public function getLocation(): Location { return $this->location; }
    public function setLocation(Location $location): static { $this->location = $location; return $this; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): static { $this->quantity = $quantity; return $this; }
    public function increaseQuantity(int $qty): static { $this->quantity += $qty; return $this; }
    public function decreaseQuantity(int $qty): static { $this->quantity -= $qty; return $this; }

    public function getLotNumber(): ?string { return $this->lotNumber; }
    public function setLotNumber(?string $lotNumber): static { $this->lotNumber = $lotNumber; return $this; }

    public function getReceivedAt(): \DateTimeImmutable { return $this->receivedAt; }
    public function setReceivedAt(\DateTimeImmutable $dt): static { $this->receivedAt = $dt; return $this; }

    public function getExpirationDate(): ?\DateTimeImmutable { return $this->expirationDate; }
    public function setExpirationDate(?\DateTimeImmutable $d): static { $this->expirationDate = $d; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
