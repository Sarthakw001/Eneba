<?php

namespace App\Service\Catalog;

use App\Service\Media\MediaUrl;

/** Turns a catalog row into the JSON "product card" that the frontend shows in grids and rails. */
final class ProductCardPresenter
{
    public static function card(array $row): array
    {
        $price = null !== $row['min_price'] ? (int) $row['min_price'] : null;
        $msrp = (int) $row['msrp_cents'];

        return [
            'id' => (int) $row['id'],
            'slug' => $row['slug'],
            'title' => $row['title'],
            'type' => $row['type'],
            'coverUrl' => MediaUrl::versioned($row['cover_url']),
            'platform' => ['slug' => $row['platform_slug'], 'name' => $row['platform_name']],
            'region' => ['slug' => $row['region_slug'], 'name' => $row['region_name']],
            'priceCents' => $price,
            'msrpCents' => $msrp,
            'discountPercent' => self::discount($price, $msrp),
            'currency' => 'EUR',
            'offerCount' => (int) ($row['offer_count'] ?? 0),
            'releaseDate' => $row['release_date'] ? substr((string) $row['release_date'], 0, 10) : null,
        ];
    }

    public static function discount(?int $priceCents, int $msrpCents): int
    {
        if (null === $priceCents || $msrpCents <= 0 || $priceCents >= $msrpCents) {
            return 0;
        }

        return (int) round(100 - $priceCents * 100 / $msrpCents);
    }
}
