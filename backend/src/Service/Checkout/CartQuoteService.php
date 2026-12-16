<?php

namespace App\Service\Checkout;

use App\Repository\OfferRepository;
use App\Service\Media\MediaUrl;

/**
 * The cart lives in the browser (so guests can use it too), but prices and stock
 * always come from here. The frontend never trusts the prices it stored itself.
 */
class CartQuoteService
{
    public function __construct(private readonly OfferRepository $offers)
    {
    }

    /** @param array<int, int> $lines offerId => quantity */
    public function quote(array $lines): array
    {
        $offers = $this->offers->findByIdsWithProduct(array_keys($lines));
        $items = [];
        $total = 0;

        foreach ($lines as $offerId => $quantity) {
            $offer = $offers[$offerId] ?? null;
            if (null === $offer || !$offer->isActive() || !$offer->getProduct()->isActive()) {
                $items[] = ['offerId' => $offerId, 'available' => false, 'problem' => 'not_found', 'quantity' => 0, 'requestedQuantity' => $quantity];
                continue;
            }

            $product = $offer->getProduct();
            $available = min($offer->getStock(), CartLines::MAX_QUANTITY);
            $finalQty = min($quantity, $available);
            $line = $offer->getPriceCents() * $finalQty;
            $total += $line;

            $items[] = [
                'offerId' => $offerId,
                'available' => $finalQty > 0,
                'problem' => 0 === $available ? 'out_of_stock' : ($finalQty < $quantity ? 'quantity_reduced' : null),
                'requestedQuantity' => $quantity,
                'quantity' => $finalQty,
                'maxQuantity' => $available,
                'unitPriceCents' => $offer->getPriceCents(),
                'lineTotalCents' => $line,
                'product' => [
                    'slug' => $product->getSlug(),
                    'title' => $product->getTitle(),
                    'coverUrl' => MediaUrl::versioned($product->getCoverUrl()),
                    'platform' => $product->getPlatform()->getName(),
                    'region' => $product->getRegion()->getName(),
                    'msrpCents' => $product->getMsrpCents(),
                ],
                'seller' => ['name' => $offer->getSeller()->getName(), 'rating' => $offer->getSeller()->getRating()],
            ];
        }

        return ['items' => $items, 'totalCents' => $total, 'currency' => 'EUR'];
    }
}
