<?php

namespace App\Entity;

use App\Repository\PickingOrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PickingOrderRepository::class)]
class PickingOrder
{
    public const STATUS_NEW = 'NEW';
    public const STATUS_RESERVED = 'RESERVED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 32)]
    private string $status = self::STATUS_NEW;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(
        mappedBy: 'order',
        targetEntity: PickingOrderItem::class,
        cascade: ['persist'],
        orphanRemoval: true
    )]
    private Collection $items;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, PickingOrderItem> */
    public function getItems(): Collection { return $this->items; }

    public function addItem(PickingOrderItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setOrder($this);
        }
        return $this;
    }

    public function removeItem(PickingOrderItem $item): static
    {
        if ($this->items->removeElement($item)) {
            // orphanRemoval=true удалит item сам
        }
        return $this;
    }
}
