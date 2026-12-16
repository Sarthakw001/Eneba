<?php

namespace App\Controller\Api;

use App\Service\Media\MediaUrl;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * "Someone just bought ..." pop-ups, like on Eneba.
 *
 * The browser asks every few seconds: GET /api/live/purchases?after=<last id it saw>.
 * The first call (no "after") only returns the cursor, so old purchases are not shown.
 * Buyers stay anonymous: only the product is returned.
 */
final class LiveController
{
    #[Route('/api/live/purchases', methods: ['GET'])]
    public function purchases(Request $request, Connection $db): JsonResponse
    {
        if (!$request->query->has('after')) {
            $last = (int) $db->fetchOne('SELECT COALESCE(MAX(id), 0) FROM order_item');

            return new JsonResponse(['cursor' => $last, 'items' => []]);
        }

        $after = max(0, $request->query->getInt('after'));
        $rows = $db->fetchAllAssociative(
            "SELECT oi.id, oi.product_title, p.slug, p.cover_url, pl.name AS platform, po.paid_at
             FROM order_item oi JOIN purchase_order po ON po.id = oi.order_id
             JOIN product p ON p.id = oi.product_id JOIN platform pl ON pl.id = p.platform_id
             WHERE oi.id > :after AND po.status IN ('paid', 'refunded') AND po.paid_at >= :since
             ORDER BY oi.id ASC LIMIT 5",
            ['after' => $after, 'since' => (new \DateTimeImmutable('-30 minutes'))->format('Y-m-d H:i:s')],
        );

        // Move the cursor past pending orders too, so they are not asked for again and again.
        $cursor = max($after, (int) $db->fetchOne('SELECT COALESCE(MAX(oi.id), 0) FROM order_item oi JOIN purchase_order po ON po.id = oi.order_id WHERE po.status <> \'pending\''));
        if ([] !== $rows) {
            $cursor = max(array_map(static fn ($r) => (int) $r['id'], $rows));
        }

        return new JsonResponse([
            'cursor' => $cursor,
            'items' => array_map(static fn (array $r) => [
                'id' => (int) $r['id'],
                'productTitle' => $r['product_title'],
                'productSlug' => $r['slug'],
                'coverUrl' => MediaUrl::versioned($r['cover_url']),
                'platform' => $r['platform'],
                'paidAt' => (new \DateTimeImmutable($r['paid_at']))->format(\DATE_ATOM),
            ], $rows),
        ]);
    }
}
