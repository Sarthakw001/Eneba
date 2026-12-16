<?php

namespace App\Entity;

use App\Repository\RefundRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Money given back for one key. The key itself goes back on sale (it was never revealed),
 * so we keep only a masked copy of its code here, for the buyer's order history.
 */
#[ORM\Entity(repositoryClass: RefundRepository::class)]
class Refund
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Order $order;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private OrderItem $orderItem;

    #[ORM\Column(length: 64)]
    private string $maskedCode;

    #[ORM\Column]
    private int $amountCents;

    #[ORM\Column(length: 64)]
    private string $paymentReference;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(OrderItem $orderItem, string $maskedCode, int $amountCents, string $paymentReference)
    {
        $this->order = $orderItem->getOrder();
        $this->orderItem = $orderItem;
        $this->maskedCode = $maskedCode;
        $this->amountCents = $amountCents;
        $this->paymentReference = $paymentReference;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getOrder(): Order { return $this->order; }
    public function getOrderItem(): OrderItem { return $this->orderItem; }
    public function getMaskedCode(): string { return $this->maskedCode; }
    public function getAmountCents(): int { return $this->amountCents; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
