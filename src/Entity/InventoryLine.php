<?php

namespace App\Entity;

use App\Repository\InventoryLineRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InventoryLineRepository::class)]
class InventoryLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false)]
    private Inventory $inventory;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Location $location;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\Column(type: 'integer')]
    private int $expectedQty = 0;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $countedQty = null;

    public function getId(): ?int { return $this->id; }

    public function getInventory(): Inventory { return $this->inventory; }
    public function setInventory(Inventory $inventory): static { $this->inventory = $inventory; return $this; }

    public function getLocation(): Location { return $this->location; }
    public function setLocation(Location $location): static { $this->location = $location; return $this; }

    public function getProduct(): Product { return $this->product; }
    public function setProduct(Product $product): static { $this->product = $product; return $this; }

    public function getExpectedQty(): int { return $this->expectedQty; }
    public function setExpectedQty(int $expectedQty): static { $this->expectedQty = $expectedQty; return $this; }

    public function getCountedQty(): ?int { return $this->countedQty; }
    public function setCountedQty(?int $countedQty): static { $this->countedQty = $countedQty; return $this; }
}
