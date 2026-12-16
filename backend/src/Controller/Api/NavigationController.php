<?php

namespace App\Controller\Api;

use App\Enum\ProductType;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Navigation under the header:
 *  - "links": the quick links in the purple bar
 *  - "categories": the groups shown in the "Categories" menu (types, platforms, genres),
 *    with the number of products in each, so empty categories are never shown.
 */
final class NavigationController
{
    #[Route('/api/navigation', methods: ['GET'])]
    public function __invoke(Connection $db): JsonResponse
    {
        $links = [['label' => 'All products', 'url' => '/store'], ['label' => 'Cheap games', 'url' => '/store?type=game&sort=discount']];
        foreach ([ProductType::GiftCard, ProductType::Subscription, ProductType::Dlc, ProductType::Software] as $type) {
            $links[] = ['label' => $type->label(), 'url' => '/store?type='.$type->value];
        }
        foreach ($db->fetchAllAssociative('SELECT slug, name FROM platform ORDER BY sort_order LIMIT 5') as $row) {
            $links[] = ['label' => $row['name'], 'url' => '/store?platform='.$row['slug']];
        }

        return (new JsonResponse(['links' => $links, 'categories' => $this->categories($db)]))->setPublic()->setMaxAge(60);
    }

    private function categories(Connection $db): array
    {
        $types = [];
        $typeCounts = $db->fetchAllKeyValue('SELECT type, COUNT(*) FROM product WHERE active = 1 GROUP BY type');
        foreach (ProductType::cases() as $type) {
            if (($typeCounts[$type->value] ?? 0) > 0) {
                $types[] = ['label' => $type->label(), 'url' => '/store?type='.$type->value, 'icon' => $type->value, 'count' => (int) $typeCounts[$type->value]];
            }
        }

        $platforms = array_map(static fn (array $r) => [
            'label' => $r['name'], 'url' => '/store?platform='.$r['slug'], 'icon' => $r['slug'], 'count' => (int) $r['count'],
        ], $db->fetchAllAssociative(
            'SELECT pl.slug, pl.name, COUNT(p.id) AS count FROM platform pl JOIN product p ON p.platform_id = pl.id AND p.active = 1
             GROUP BY pl.id, pl.slug, pl.name ORDER BY MIN(pl.sort_order)'
        ));

        $genres = array_map(static fn (array $r) => [
            'label' => $r['name'], 'url' => '/store?genre='.$r['slug'], 'icon' => 'gamepad', 'count' => (int) $r['count'],
        ], $db->fetchAllAssociative(
            'SELECT g.slug, g.name, COUNT(pg.product_id) AS count FROM genre g JOIN product_genre pg ON pg.genre_id = g.id JOIN product p ON p.id = pg.product_id AND p.active = 1
             GROUP BY g.id, g.slug, g.name ORDER BY g.name'
        ));

        return [
            ['title' => 'Product types', 'items' => $types],
            ['title' => 'Platforms', 'items' => $platforms],
            ['title' => 'Genres', 'items' => $genres],
        ];
    }
}
