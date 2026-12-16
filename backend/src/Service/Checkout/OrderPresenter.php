<?php

namespace App\Service\Checkout;

use App\Entity\Order;
use App\Entity\ProductKey;
use App\Entity\Refund;
use App\Enum\OrderStatus;
use App\Service\Media\MediaUrl;

/** Order -> JSON. Keys are only included for paid orders, and stay hidden until revealed. */
final class OrderPresenter
{
    /** @param list<Refund> $refunds refunds of this order (they hold masked codes of refunded keys) */
    public static function full(Order $order, array $refunds = []): array
    {
        $showKeys = \in_array($order->getStatus(), [OrderStatus::Paid, OrderStatus::Refunded], true);
        $now = new \DateTimeImmutable();

        $refundsByItem = [];
        foreach ($refunds as $refund) {
            $refundsByItem[$refund->getOrderItem()->getId()][] = [
                'maskedCode' => $refund->getMaskedCode(),
                'amountCents' => $refund->getAmountCents(),
                'createdAt' => $refund->getCreatedAt()->format(\DATE_ATOM),
            ];
        }

        return self::base($order) + [
            'items' => array_map(static fn ($item) => [
                'productSlug' => $item->getProduct()->getSlug(),
                'productTitle' => $item->getProductTitle(),
                'coverUrl' => MediaUrl::versioned($item->getProduct()->getCoverUrl()),
                'platform' => $item->getProduct()->getPlatform()->getName(),
                'activationHint' => $item->getProduct()->getPlatform()->getActivationHint(),
                'region' => $item->getProduct()->getRegion()->getName(),
                'sellerName' => $item->getSellerName(),
                'unitPriceCents' => $item->getUnitPriceCents(),
                'quantity' => $item->getQuantity(),
                'lineTotalCents' => $item->getLineTotalCents(),
                'keys' => $showKeys ? array_values(array_map(
                    static fn (ProductKey $key) => self::key($key) + ['refundable' => OrderService::isRefundable($key, $order, $now)],
                    $item->getKeys()->toArray(),
                )) : [],
                'refunds' => $refundsByItem[$item->getId()] ?? [],
            ], $order->getItems()->toArray()),
        ];
    }

    public static function summary(Order $order): array
    {
        $items = $order->getItems()->toArray();
        $first = $items[0] ?? null;

        return self::base($order) + [
            'itemCount' => array_sum(array_map(static fn ($i) => $i->getQuantity(), $items)),
            'titles' => array_map(static fn ($i) => $i->getProductTitle(), $items),
            'coverUrl' => MediaUrl::versioned($first?->getProduct()->getCoverUrl()),
        ];
    }

    public static function key(ProductKey $key): array
    {
        $revealed = null !== $key->getRevealedAt();

        return [
            'id' => $key->getId(),
            'revealed' => $revealed,
            'code' => $revealed ? $key->getCode() : null,
            'masked' => self::mask($key->getCode()),
        ];
    }

    /** "ABCDE-FGHIJ-KLMNO" -> "•••••-•••••-KLMNO" */
    public static function mask(string $code): string
    {
        return preg_replace('/[A-Z0-9]/', '•', substr($code, 0, -5)).substr($code, -5);
    }

    private static function base(Order $order): array
    {
        $now = new \DateTimeImmutable();
        $pending = $order->isPending();
        $paid = \in_array($order->getStatus(), [OrderStatus::Paid, OrderStatus::Refunded], true);

        return [
            'reference' => $order->getReference(),
            'status' => $order->getStatus()->value,
            'totalCents' => $order->getTotalCents(),
            'refundedCents' => $order->getRefundedCents(),
            'currency' => $order->getCurrency(),
            'createdAt' => $order->getCreatedAt()->format(\DATE_ATOM),
            'expiresAt' => $pending ? $order->getExpiresAt()->format(\DATE_ATOM) : null,
            'secondsLeft' => $pending ? max(0, $order->getExpiresAt()->getTimestamp() - $now->getTimestamp()) : 0,
            'paidAt' => $order->getPaidAt()?->format(\DATE_ATOM),
            'payment' => $paid ? [
                'brand' => $order->getCardBrand(),
                'last4' => $order->getCardLast4(),
                'reference' => $order->getPaymentReference(),
            ] : null,
            'lastPaymentError' => $pending ? $order->getLastPaymentError() : null,
        ];
    }
}
