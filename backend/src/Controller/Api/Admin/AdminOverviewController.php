<?php

namespace App\Controller\Api\Admin;

use App\Entity\Seller;
use App\Http\ApiException;
use App\Http\JsonBody;
use App\Service\Seller\SellerService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Admin panel: shop numbers, latest orders, and sellers (verify badge). */
#[Route('/api/admin', requirements: ['id' => '\d+'])]
final class AdminOverviewController
{
    public function __construct(private readonly Connection $db)
    {
    }

    #[Route('/overview', methods: ['GET'])]
    public function overview(): JsonResponse
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d H:i:s');
        $s = $this->db->fetchAssociative(
            "SELECT
                (SELECT COALESCE(SUM(total_cents - refunded_cents), 0) FROM purchase_order WHERE status IN ('paid', 'refunded')) AS revenue_cents,
                (SELECT COALESCE(SUM(total_cents - refunded_cents), 0) FROM purchase_order WHERE status IN ('paid', 'refunded') AND paid_at >= :today) AS revenue_today_cents,
                (SELECT COUNT(*) FROM purchase_order WHERE status IN ('paid', 'refunded')) AS paid_orders,
                (SELECT COUNT(*) FROM purchase_order WHERE status = 'pending') AS pending_orders,
                (SELECT COUNT(*) FROM product_key WHERE status = 'sold') AS keys_sold,
                (SELECT COALESCE(SUM(stock), 0) FROM offer WHERE active = 1) AS keys_in_stock,
                (SELECT COALESCE(SUM(refunded_cents), 0) FROM purchase_order) AS refunded_cents,
                (SELECT COUNT(*) FROM app_user) AS users,
                (SELECT COUNT(*) FROM seller) AS sellers,
                (SELECT COUNT(*) FROM product WHERE active = 1) AS active_products",
            ['today' => $today],
        );

        $orders = $this->db->fetchAllAssociative(
            'SELECT po.reference, po.status, po.total_cents, po.refunded_cents, po.created_at, u.email,
                    (SELECT COUNT(*) FROM order_item oi WHERE oi.order_id = po.id) AS line_count
             FROM purchase_order po JOIN app_user u ON u.id = po.user_id
             ORDER BY po.id DESC LIMIT 15'
        );

        return new JsonResponse([
            'stats' => array_map('intval', $s),
            'recentOrders' => array_map(static fn (array $o) => [
                'reference' => $o['reference'],
                'status' => $o['status'],
                'totalCents' => (int) $o['total_cents'],
                'refundedCents' => (int) $o['refunded_cents'],
                'createdAt' => (new \DateTimeImmutable($o['created_at']))->format(\DATE_ATOM),
                'buyer' => $o['email'],
                'lines' => (int) $o['line_count'],
            ], $orders),
        ]);
    }

    #[Route('/sellers', methods: ['GET'])]
    public function sellers(): JsonResponse
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT s.id, s.slug, s.name, s.rating, s.reviews_count, s.verified, s.avatar_color, s.joined_at, u.email AS owner,
                    (SELECT COUNT(*) FROM offer o WHERE o.seller_id = s.id AND o.active = 1) AS offers,
                    (SELECT COALESCE(SUM(o.stock), 0) FROM offer o WHERE o.seller_id = s.id AND o.active = 1) AS stock,
                    (SELECT COUNT(*) FROM product_key k JOIN offer o ON o.id = k.offer_id WHERE o.seller_id = s.id AND k.status = 'sold') AS sold
             FROM seller s LEFT JOIN app_user u ON u.id = s.user_id
             ORDER BY s.name"
        );

        return new JsonResponse(['sellers' => array_map(static fn (array $r) => [
            'id' => (int) $r['id'],
            'slug' => $r['slug'],
            'name' => $r['name'],
            'rating' => (float) $r['rating'],
            'reviewsCount' => (int) $r['reviews_count'],
            'verified' => (bool) $r['verified'],
            'avatarColor' => $r['avatar_color'],
            'joinedAt' => substr((string) $r['joined_at'], 0, 10),
            'owner' => $r['owner'],
            'offers' => (int) $r['offers'],
            'stock' => (int) $r['stock'],
            'sold' => (int) $r['sold'],
        ], $rows)]);
    }

    /** Give or take the "verified seller" badge: {"verified": true} */
    #[Route('/sellers/{id}', methods: ['PATCH'])]
    public function verifySeller(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $seller = $em->find(Seller::class, $id) ?? throw ApiException::notFound('Seller');
        $seller->setVerified((bool) (JsonBody::from($request)['verified'] ?? false));
        $em->flush();

        return new JsonResponse(['seller' => SellerService::presentSeller($seller)]);
    }
}
