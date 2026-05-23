<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\CurrentStockSnapshotRepository;

#[ORM\Entity(repositoryClass: CurrentStockSnapshotRepository::class)]
#[ORM\Table(name: 'current_stock_snapshots')]
class CurrentStockSnapshot
{
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'id', nullable: false)]
    private ?Product $product = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $currentQuantity = null;

    #[ORM\OneToOne(targetEntity: InventoryEvent::class)]
    #[ORM\JoinColumn(name: 'last_event_id', referencedColumnName: 'id', nullable: true)]
    private ?InventoryEvent $lastEvent = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->updatedAt = new \DateTime();
    }

    public function getCurrentQuantity(): ?string
    {
        return $this->currentQuantity;
    }

    public function setCurrentQuantity(string $currentQuantity): static
    {
        $this->currentQuantity = $currentQuantity;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTime $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): static
    {
        $this->product = $product;

        return $this;
    }

    public function getLastEvent(): ?InventoryEvent
    {
        return $this->lastEvent;
    }

    public function setLastEvent(?InventoryEvent $lastEvent): static
    {
        $this->lastEvent = $lastEvent;

        return $this;
    }
}