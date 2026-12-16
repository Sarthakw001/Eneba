<?php

namespace App\Entity;

use App\Enum\KeyStatus;
use App\Repository\ProductKeyRepository;
use Doctrine\ORM\Mapping as ORM;

/** A digital key (activation code) that belongs to one seller offer. */
#[ORM\Entity(repositoryClass: ProductKeyRepository::class)]
#[ORM\Index(name: 'idx_key_offer_status', columns: ['offer_id', 'status'])]
class ProductKey
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Offer $offer;

    #[ORM\Column(length: 64)]
    private string $code;

    #[ORM\Column(length: 16, enumType: KeyStatus::class)]
    private KeyStatus $status = KeyStatus::Available;

    #[ORM\ManyToOne(inversedBy: 'keys')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?OrderItem $orderItem = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $soldAt = null;

    /** When the buyer first looked at the key. Eneba-style refunds are only for unseen keys. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $revealedAt = null;

    public function __construct(Offer $offer, string $code)
    {
        $this->offer = $offer;
        $this->code = $code;
    }

    public function reserveFor(OrderItem $item): void
    {
        if (KeyStatus::Available !== $this->status) {
            throw new \LogicException('Only available keys can be reserved.');
        }
        $this->status = KeyStatus::Reserved;
        $this->orderItem = $item;
        $item->addKey($this);
    }

    public function release(): void
    {
        $this->status = KeyStatus::Available;
        $this->orderItem = null;
    }

    public function markSold(\DateTimeImmutable $at): void
    {
        $this->status = KeyStatus::Sold;
        $this->soldAt = $at;
    }

    /**
     * A refunded key that the buyer never revealed goes back on sale.
     * Nobody has seen it, so it is safe to sell it again.
     */
    public function refundToStock(): void
    {
        if (KeyStatus::Sold !== $this->status || null !== $this->revealedAt) {
            throw new \LogicException('Only sold keys that were never revealed can go back to stock.');
        }
        $this->status = KeyStatus::Available;
        $this->orderItem = null;
        $this->soldAt = null;
    }

    public function reveal(): void
    {
        $this->revealedAt ??= new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getOffer(): Offer { return $this->offer; }
    public function getCode(): string { return $this->code; }
    public function getStatus(): KeyStatus { return $this->status; }
    public function getOrderItem(): ?OrderItem { return $this->orderItem; }
    public function getSoldAt(): ?\DateTimeImmutable { return $this->soldAt; }
    public function getRevealedAt(): ?\DateTimeImmutable { return $this->revealedAt; }
}
