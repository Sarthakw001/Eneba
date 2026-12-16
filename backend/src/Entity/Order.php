<?php

namespace App\Entity;

use App\Enum\OrderStatus;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'purchase_order')]
#[ORM\Index(name: 'idx_order_status_expires', columns: ['status', 'expires_at'])]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Public order number shown to the buyer and used in URLs (not the database id). */
    #[ORM\Column(length: 20, unique: true)]
    private string $reference;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $user;

    #[ORM\Column(length: 16, enumType: OrderStatus::class)]
    private OrderStatus $status = OrderStatus::Pending;

    #[ORM\Column]
    private int $totalCents = 0;

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** Keys are reserved until this time. After that the order expires. */
    #[ORM\Column]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $paymentReference = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $cardBrand = null;

    #[ORM\Column(length: 4, nullable: true)]
    private ?string $cardLast4 = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lastPaymentError = null;

    /** Money given back for refunded keys, in cents. */
    #[ORM\Column(options: ['default' => 0])]
    private int $refundedCents = 0;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    public function __construct(string $reference, User $user, \DateTimeImmutable $expiresAt)
    {
        $this->reference = $reference;
        $this->user = $user;
        $this->createdAt = new \DateTimeImmutable();
        $this->expiresAt = $expiresAt;
        $this->items = new ArrayCollection();
    }

    public function addItem(OrderItem $item): void
    {
        $this->items->add($item);
        $this->totalCents += $item->getLineTotalCents();
    }

    public function isPending(): bool
    {
        return OrderStatus::Pending === $this->status;
    }

    public function isReservationOver(\DateTimeImmutable $now): bool
    {
        return $this->isPending() && $this->expiresAt <= $now;
    }

    public function markPaid(\DateTimeImmutable $at, string $paymentReference, string $cardBrand, string $cardLast4): void
    {
        $this->status = OrderStatus::Paid;
        $this->paidAt = $at;
        $this->paymentReference = $paymentReference;
        $this->cardBrand = $cardBrand;
        $this->cardLast4 = $cardLast4;
        $this->lastPaymentError = null;
    }

    public function markPaymentFailed(string $message): void
    {
        $this->lastPaymentError = $message;
    }

    public function addRefund(int $amountCents): void
    {
        if (OrderStatus::Paid !== $this->status) {
            throw new \LogicException('Only paid orders can be refunded.');
        }
        $this->refundedCents += $amountCents;
        if ($this->refundedCents >= $this->totalCents) {
            $this->status = OrderStatus::Refunded;
        }
    }

    public function close(OrderStatus $status): void
    {
        if (!\in_array($status, [OrderStatus::Expired, OrderStatus::Cancelled], true)) {
            throw new \LogicException('An order can only be closed as expired or cancelled.');
        }
        $this->status = $status;
    }

    public function getId(): ?int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getUser(): User { return $this->user; }
    public function getStatus(): OrderStatus { return $this->status; }
    public function getTotalCents(): int { return $this->totalCents; }
    public function getCurrency(): string { return $this->currency; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function getPaymentReference(): ?string { return $this->paymentReference; }
    public function getCardBrand(): ?string { return $this->cardBrand; }
    public function getCardLast4(): ?string { return $this->cardLast4; }
    public function getLastPaymentError(): ?string { return $this->lastPaymentError; }
    public function getRefundedCents(): int { return $this->refundedCents; }
    /** @return Collection<int, OrderItem> */
    public function getItems(): Collection { return $this->items; }
}
