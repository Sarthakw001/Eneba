<?php

namespace App\Service\Checkout;

use App\Entity\Order;
use App\Entity\ProductKey;
use App\Enum\OrderStatus;
use App\Service\Media\MediaUrl;

/** Order -> JSON. Keys are only included for paid orders, and stay hidden until revealed. */
final class OrderPresenter
{
    public static function full(Order $order): array
    {
        $paid = OrderStatus::Paid === $order->getStatus();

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
                'keys' => $paid ? array_values(array_map(self::key(...), $item->getKeys()->toArray())) : [],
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
            'masked' => (string) preg_replace('/[A-Z0-9]/', '•', substr($key->getCode(), 0, -5)).substr($key->getCode(), -5),
        ];
    }

    private static function base(Order $order): array
    {
        $now = new \DateTimeImmutable();
        $pending = $order->isPending();

        return [
            'reference' => $order->getReference(),
            'status' => $order->getStatus()->value,
            'totalCents' => $order->getTotalCents(),
            'currency' => $order->getCurrency(),
            'createdAt' => $order->getCreatedAt()->format(\DATE_ATOM),
            'expiresAt' => $pending ? $order->getExpiresAt()->format(\DATE_ATOM) : null,
            'secondsLeft' => $pending ? max(0, $order->getExpiresAt()->getTimestamp() - $now->getTimestamp()) : 0,
            'paidAt' => $order->getPaidAt()?->format(\DATE_ATOM),
            'payment' => OrderStatus::Paid === $order->getStatus() ? [
                'brand' => $order->getCardBrand(),
                'last4' => $order->getCardLast4(),
                'reference' => $order->getPaymentReference(),
            ] : null,
            'lastPaymentError' => $pending ? $order->getLastPaymentError() : null,
        ];
    }
}
