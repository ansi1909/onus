<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\InventoryEventRepository;

#[ORM\Entity(repositoryClass: InventoryEventRepository::class)]
#[ORM\Table(name: 'inventory_events')]
class InventoryEvent
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Product $product = null;

    #[ORM\Column(length: 50)]
    private ?string $eventType = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $quantity = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $referenceDoc = null;

    #[ORM\Column(type: 'string', length: 36)]
    private ?string $userId = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $eventTimestamp = null;

    #[ORM\Column(length: 64)]
    private ?string $previousHash = null;

    #[ORM\Column(length: 64)]
    private ?string $currentHash = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $digitalSignature = null;

    public function __construct()
    {
        $this->eventTimestamp = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getEventType(): ?string
    {
        return $this->eventType;
    }

    public function setEventType(string $eventType): static
    {
        $this->eventType = $eventType;

        return $this;
    }

    public function getQuantity(): ?string
    {
        return $this->quantity;
    }

    public function setQuantity(string $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getReferenceDoc(): ?string
    {
        return $this->referenceDoc;
    }

    public function setReferenceDoc(?string $referenceDoc): static
    {
        $this->referenceDoc = $referenceDoc;

        return $this;
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    public function setUserId(string $userId): static
    {
        $this->userId = $userId;

        return $this;
    }

    public function getEventTimestamp(): ?\DateTimeImmutable
    {
        return $this->eventTimestamp;
    }

    public function setEventTimestamp(\DateTimeImmutable $eventTimestamp): static
    {
        $this->eventTimestamp = $eventTimestamp;

        return $this;
    }

    public function getPreviousHash(): ?string
    {
        return $this->previousHash;
    }

    public function setPreviousHash(string $previousHash): static
    {
        $this->previousHash = $previousHash;

        return $this;
    }

    public function getCurrentHash(): ?string
    {
        return $this->currentHash;
    }

    public function setCurrentHash(string $currentHash): static
    {
        $this->currentHash = $currentHash;

        return $this;
    }

    public function getDigitalSignature(): ?string
    {
        return $this->digitalSignature;
    }

    public function setDigitalSignature(?string $digitalSignature): static
    {
        $this->digitalSignature = $digitalSignature;

        return $this;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): static
    {
        $this->product = $product;

        return $this;
    }
}