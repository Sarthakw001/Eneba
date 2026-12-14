<?php

namespace App\Service\Homepage\Provider;

use App\Entity\HomepageBlock;
use App\Service\Catalog\CatalogFilters;
use App\Service\Catalog\CatalogQuery;
use App\Service\Homepage\BlockProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * A rail built from store filters saved in the block settings,
 * e.g. {"type": ["gift_card"], "sort": "popular", "limit": 10}.
 * Data source: the catalog (same query as the store page).
 */
#[AsTaggedItem('collection')]
final class CollectionProvider implements BlockProviderInterface
{
    public function __construct(private readonly CatalogQuery $catalog)
    {
    }

    public function display(): string
    {
        return 'product_rail';
    }

    public function provide(HomepageBlock $block): array
    {
        $s = $block->getSettings();
        $filters = new CatalogFilters(
            platforms: (array) ($s['platform'] ?? []),
            regions: (array) ($s['region'] ?? []),
            types: (array) ($s['type'] ?? []),
            genres: (array) ($s['genre'] ?? []),
            inStockOnly: true,
            sort: \in_array($s['sort'] ?? '', CatalogFilters::SORTS, true) ? $s['sort'] : 'popular',
            perPage: (int) ($s['limit'] ?? 10),
        );

        return ['products' => $this->catalog->list($filters)['items']];
    }
}
