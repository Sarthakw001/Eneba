<?php

namespace App\Controller\Api;

use App\Enum\ProductType;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/** Links for the purple category bar under the header. */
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

        return (new JsonResponse(['links' => $links]))->setPublic()->setMaxAge(300);
    }
}
