<?php

namespace App\Service\Homepage\Provider;

use App\Entity\HomepageBlock;
use App\Enum\ProductType;
use App\Service\Homepage\BlockProviderInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/** Shortcut tiles under the banner. Data source: product types and the platform table. */
#[AsTaggedItem('category_tiles')]
final class CategoryTilesProvider implements BlockProviderInterface
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function display(): string
    {
        return 'category_tiles';
    }

    public function provide(HomepageBlock $block): array
    {
        $tiles = [];

        $typeCounts = $this->db->fetchAllKeyValue('SELECT type, COUNT(*) FROM product WHERE active = 1 GROUP BY type');
        foreach (ProductType::cases() as $type) {
            if (($typeCounts[$type->value] ?? 0) > 0) {
                $tiles[] = ['label' => $type->label(), 'icon' => $type->value, 'url' => '/store?type='.$type->value, 'count' => (int) $typeCounts[$type->value]];
            }
        }

        $platforms = $this->db->fetchAllAssociative(
            'SELECT pl.slug, pl.name, COUNT(p.id) AS count FROM platform pl JOIN product p ON p.platform_id = pl.id AND p.active = 1
             GROUP BY pl.id, pl.slug, pl.name ORDER BY MIN(pl.sort_order)'
        );
        foreach ($platforms as $row) {
            $tiles[] = ['label' => $row['name'], 'icon' => $row['slug'], 'url' => '/store?platform='.$row['slug'], 'count' => (int) $row['count']];
        }

        return ['tiles' => $tiles];
    }
}
