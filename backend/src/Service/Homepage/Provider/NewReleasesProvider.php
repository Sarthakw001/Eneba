<?php

namespace App\Service\Homepage\Provider;

use App\Entity\HomepageBlock;
use App\Service\Catalog\CatalogQuery;
use App\Service\Homepage\BlockProviderInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/** Newest games. Data source: release dates in the product table. One edition per game. */
#[AsTaggedItem('new_releases')]
final class NewReleasesProvider implements BlockProviderInterface
{
    public function __construct(private readonly Connection $db, private readonly CatalogQuery $catalog)
    {
    }

    public function display(): string
    {
        return 'product_rail';
    }

    public function provide(HomepageBlock $block): array
    {
        $limit = (int) ($block->getSettings()['limit'] ?? 10);

        // The most popular edition of each recent game, newest games first.
        $ids = $this->db->fetchFirstColumn(
            'SELECT p.id FROM product p
             WHERE p.active = 1 AND p.type = \'game\' AND p.release_date IS NOT NULL AND p.release_date <= CURRENT_DATE
               AND EXISTS (SELECT 1 FROM offer o WHERE o.product_id = p.id AND o.active = 1 AND o.stock > 0)
               AND p.popularity = (SELECT MAX(p2.popularity) FROM product p2 WHERE p2.game_group = p.game_group AND p2.active = 1)
             ORDER BY p.release_date DESC, p.id
             LIMIT '.$limit
        );

        return ['products' => $this->catalog->cardsByIds(array_map('intval', $ids))];
    }
}
