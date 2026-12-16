<?php

namespace App\Entity;

use App\Repository\OfferRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * One seller's offer for one product. Many sellers can sell the same product,
 * so the buyer can compare prices on the product page.
 */
#[ORM\Entity(repositoryClass: OfferRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_offer_product_seller', columns: ['product_id', 'seller_id'])]
#[ORM\Index(name: 'idx_offer_price', columns: ['product_id', 'active', 'stock', 'price_cents'])]
class Offer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'offers')]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Seller $seller;

    #[ORM\Column]
    private int $priceCents;

    /**
     * Number of keys still available to buy.
     * It is a copy of COUNT(keys WHERE status = available), kept in sync
     * inside the same transaction that reserves or releases keys.
     * We keep it here so the catalog can sort/filter by price and stock fast.
     */
    #[ORM\Column]
    private int $stock = 0;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Product $product, Seller $seller, int $priceCents)
    {
        $this->product = $product;
        $this->seller = $seller;
        $this->priceCents = $priceCents;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getProduct(): Product { return $this->product; }
    public function getSeller(): Seller { return $this->seller; }
    public function getPriceCents(): int { return $this->priceCents; }
    public function getStock(): int { return $this->stock; }
    public function isActive(): bool { return $this->active; }

    public function isBuyable(): bool
    {
        return $this->active && $this->stock > 0;
    }

    public function changePrice(int $priceCents): void
    {
        if ($priceCents < 1) {
            throw new \LogicException('Price must be positive.');
        }
        $this->priceCents = $priceCents;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function increaseStock(int $by): void
    {
        $this->stock += $by;
    }

    public function decreaseStock(int $by): void
    {
        if ($by > $this->stock) {
            throw new \LogicException('Stock cannot go below zero.');
        }
        $this->stock -= $by;
    }
}
