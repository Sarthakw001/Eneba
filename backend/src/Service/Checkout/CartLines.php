<?php

namespace App\Service\Checkout;

use App\Http\ApiException;

/** Reads cart lines from a request: [{"offerId": 12, "quantity": 2}, ...]. */
final class CartLines
{
    public const MAX_QUANTITY = 10;
    public const MAX_LINES = 20;

    /**
     * Merges duplicate offers and checks the numbers.
     *
     * @return array<int, int> offerId => quantity
     */
    public static function fromRequestData(mixed $items): array
    {
        if (!\is_array($items) || [] === $items) {
            throw new ApiException(422, 'empty_cart', 'Your cart is empty.');
        }
        if (\count($items) > self::MAX_LINES) {
            throw new ApiException(422, 'cart_too_big', 'Too many items in the cart.');
        }

        $lines = [];
        foreach ($items as $item) {
            $offerId = \is_array($item) ? filter_var($item['offerId'] ?? null, \FILTER_VALIDATE_INT) : false;
            $quantity = \is_array($item) ? filter_var($item['quantity'] ?? 1, \FILTER_VALIDATE_INT) : false;
            if (false === $offerId || false === $quantity || $offerId <= 0 || $quantity <= 0) {
                throw new ApiException(422, 'invalid_cart', 'The cart contains an invalid item.');
            }
            $lines[$offerId] = min(self::MAX_QUANTITY, ($lines[$offerId] ?? 0) + $quantity);
        }

        return $lines;
    }
}
