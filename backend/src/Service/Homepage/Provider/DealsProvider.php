<?php

namespace App\Service\Homepage\Provider;

use App\Entity\HomepageBlock;
use App\Service\Catalog\CatalogQuery;
use App\Service\Homepage\BlockProviderInterface;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/** Hot deals. Data source: live seller offers compared with the retail price. */
#[AsTaggedItem('deals')]
final class DealsProvider implements BlockProviderInterface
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
        $minDiscount = (int) ($settings['minDiscountPercent'] ?? 30);
        $types = (array) ($settings['type'] ?? ['game', 'dlc']);

        $ids = $this->db->fetchFirstColumn(
            'SELECT p.id
             FROM product p JOIN offer o ON o.product_id = p.id
             WHERE p.active = 1 AND o.active = 1 AND o.stock > 0 AND p.msrp_cents > 0 AND p.type IN (:types)
             GROUP BY p.id, p.msrp_cents
             HAVING MIN(o.price_cents) <= p.msrp_cents * :ratio
             ORDER BY MIN(o.price_cents) / p.msrp_cents ASC, p.id
             LIMIT '.$limit,
            ['ratio' => (100 - $minDiscount) / 100, 'types' => $types],
            ['types' => ArrayParameterType::STRING],
        );

        return ['products' => $this->catalog->cardsByIds(array_map('intval', $ids))];
    }
}
