<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: "stock_movement")]
class StockMovement
{
    public const TYPE_RECEIPT = 'RECEIPT';     // приход
    public const TYPE_RESERVE = 'RESERVE';     // резерв
    public const TYPE_UNRESERVE = 'UNRESERVE'; // разрезерв
    public const TYPE_SHIP = 'SHIP';           // отгрузка/списание
    public const TYPE_ADJUST = 'ADJUST';       // корректировка/инвентаризация

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\ManyToOne(targetEntity: Location::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Location $location;

    // delta по quantity (может быть отрицательным)
    #[ORM\Column(type: 'integer')]
    private int $quantityDelta = 0;

    // delta по reservedQuantity (может быть отрицательным)
    #[ORM\Column(type: 'integer')]
    private int $reservedDelta = 0;

    #[ORM\Column(length: 32)]
    private string $type;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $refType = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $refId = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $occurredAt;

    public function __construct()
    {
        $this->occurredAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function setProduct(Product $p): self { $this->product = $p; return $this; }
    public function setLocation(Location $l): self { $this->location = $l; return $this; }

    public function setQuantityDelta(int $d): self { $this->quantityDelta = $d; return $this; }
    public function setReservedDelta(int $d): self { $this->reservedDelta = $d; return $this; }

    public function setType(string $t): self { $this->type = $t; return $this; }

    public function setRef(?string $type, ?int $id): self { $this->refType = $type; $this->refId = $id; return $this; }
}
