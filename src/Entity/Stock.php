<?php
// src/Entity/Stock.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\StockRepository;

#[ORM\Entity(repositoryClass: StockRepository::class)]
#[ORM\Table(name: 'stocks')]
class Stock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?Product $product = null;

    #[ORM\Column]
    private int $quantity = 0;

    #[ORM\Column]
    private int $minimumStockLevel = 10;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $lastUpdated = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->lastUpdated = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;
        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): self
    {
        $this->quantity = $quantity;
        $this->lastUpdated = new \DateTime();
        return $this;
    }

    public function getMinimumStockLevel(): int
    {
        return $this->minimumStockLevel;
    }

    public function setMinimumStockLevel(int $minimumStockLevel): self
    {
        $this->minimumStockLevel = $minimumStockLevel;
        return $this;
    }

    public function getLastUpdated(): ?\DateTimeInterface
    {
        return $this->lastUpdated;
    }

    public function setLastUpdated(\DateTimeInterface $lastUpdated): self
    {
        $this->lastUpdated = $lastUpdated;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->minimumStockLevel;
    }

    public function getStockStatus(): string
    {
        if ($this->quantity <= 0) {
            return 'out_of_stock';
        } elseif ($this->isLowStock()) {
            return 'low_stock';
        } else {
            return 'in_stock';
        }
    }

    public function getStockStatusColor(): string
    {
        return match($this->getStockStatus()) {
            'out_of_stock' => 'danger',
            'low_stock' => 'warning',
            'in_stock' => 'success',
            default => 'secondary',
        };
    }

    public function addStock(int $amount): self
    {
        $this->quantity += $amount;
        $this->lastUpdated = new \DateTime();
        return $this;
    }

    public function removeStock(int $amount): self
    {
        $this->quantity = max(0, $this->quantity - $amount);
        $this->lastUpdated = new \DateTime();
        return $this;
    }

    public function hasEnoughStock(int $requestedAmount): bool
    {
        return $this->quantity >= $requestedAmount;
    }
}