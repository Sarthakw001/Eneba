<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * One line of an order. Title, seller name and price are copied here
 * so the order history stays correct even if the product changes later.
 */
#[ORM\Entity]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Order $order;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Offer $offer;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\Column(length: 200)]
    private string $productTitle;

    #[ORM\Column(length: 80)]
    private string $sellerName;

    #[ORM\Column]
    private int $unitPriceCents;

    #[ORM\Column]
    private int $quantity;

    /** @var Collection<int, ProductKey> */
    #[ORM\OneToMany(targetEntity: ProductKey::class, mappedBy: 'orderItem')]
    private Collection $keys;

    public function __construct(Order $order, Offer $offer, int $quantity)
    {
        $this->order = $order;
        $this->offer = $offer;
        $this->product = $offer->getProduct();
        $this->productTitle = $offer->getProduct()->getTitle();
        $this->sellerName = $offer->getSeller()->getName();
        $this->unitPriceCents = $offer->getPriceCents();
        $this->quantity = $quantity;
        $this->keys = new ArrayCollection();
    }

    /** @internal Called by ProductKey::reserveFor() to keep both sides in sync. */
    public function addKey(ProductKey $key): void
    {
        if (!$this->keys->contains($key)) {
            $this->keys->add($key);
        }
    }

    /** @internal Called when a refunded key goes back to stock. */
    public function removeKey(ProductKey $key): void
    {
        $this->keys->removeElement($key);
    }

    public function getLineTotalCents(): int
    {
        return $this->unitPriceCents * $this->quantity;
    }

    public function getId(): ?int { return $this->id; }
    public function getOrder(): Order { return $this->order; }
    public function getOffer(): Offer { return $this->offer; }
    public function getProduct(): Product { return $this->product; }
    public function getProductTitle(): string { return $this->productTitle; }
    public function getSellerName(): string { return $this->sellerName; }
    public function getUnitPriceCents(): int { return $this->unitPriceCents; }
    public function getQuantity(): int { return $this->quantity; }
    /** @return Collection<int, ProductKey> */
    public function getKeys(): Collection { return $this->keys; }
}
