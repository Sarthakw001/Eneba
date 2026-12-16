<?php

namespace App\Service\Homepage\Provider;

use App\Entity\HomepageBlock;
use App\Service\Catalog\CatalogQuery;
use App\Service\Homepage\BlockProviderInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Best sellers. Data source: paid orders of the last N days (order_item table).
 * Products with few sales fall back to their base popularity, so the rail is never empty.
 * When people buy something, it moves up here.
 */
#[AsTaggedItem('best_sellers')]
final class BestSellersProvider implements BlockProviderInterface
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
        $settings = $block->getSettings();
        $limit = (int) ($settings['limit'] ?? 10);
        $days = (int) ($settings['days'] ?? 30);

        $ids = $this->db->fetchFirstColumn(
            'SELECT p.id
             FROM product p
             LEFT JOIN (
                SELECT oi.product_id, SUM(oi.quantity) AS sold
                FROM order_item oi JOIN purchase_order po ON po.id = oi.order_id
                WHERE po.status = \'paid\' AND po.paid_at >= :since
                GROUP BY oi.product_id
             ) s ON s.product_id = p.id
             WHERE p.active = 1 AND EXISTS (SELECT 1 FROM offer o WHERE o.product_id = p.id AND o.active = 1 AND o.stock > 0)
             ORDER BY COALESCE(s.sold, 0) * 50 + p.popularity DESC, p.id
             LIMIT '.$limit,
            ['since' => (new \DateTimeImmutable("-{$days} days"))->format('Y-m-d H:i:s')],
        );

        return ['products' => $this->catalog->cardsByIds(array_map('intval', $ids))];
    }
}
