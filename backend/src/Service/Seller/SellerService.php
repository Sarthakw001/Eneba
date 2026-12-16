<?php

namespace App\Service\Seller;

use App\Entity\Offer;
use App\Entity\ProductKey;
use App\Entity\Seller;
use App\Entity\User;
use App\Http\ApiException;
use App\Repository\OfferRepository;
use App\Repository\ProductRepository;
use App\Repository\SellerRepository;
use App\Service\Media\MediaUrl;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Everything a seller does in the seller dashboard:
 * open a shop, list a product, upload keys (stock goes up), change the price, pause an offer.
 * Buyers see the changes right away, because the store reads offers and stock live.
 */
class SellerService
{
    private const AVATAR_COLORS = ['#ff5c8a', '#23c299', '#4da3ff', '#fad318', '#a66bff', '#ff8a3d', '#3ddcff', '#84e916'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Connection $db,
        private readonly SellerRepository $sellers,
        private readonly OfferRepository $offers,
        private readonly ProductRepository $products,
    ) {
    }

    public function requireSeller(User $user): Seller
    {
        return $this->sellers->findOneByUser($user)
            ?? throw new ApiException(403, 'not_a_seller', 'Open your seller shop first.');
    }

    public function openShop(User $user, string $name): Seller
    {
        if (null !== $this->sellers->findOneByUser($user)) {
            throw new ApiException(409, 'already_seller', 'You already have a seller shop.');
        }
        $name = trim($name);
        if (mb_strlen($name) < 3 || mb_strlen($name) > 40) {
            throw ApiException::validation(['name' => 'Shop name must be 3 to 40 characters.']);
        }
        if (null !== $this->sellers->findOneBy(['name' => $name])) {
            throw ApiException::validation(['name' => 'This shop name is taken.']);
        }

        $base = strtolower((string) (new AsciiSlugger())->slug($name)) ?: 'shop';
        $slug = $base;
        for ($i = 2; null !== $this->sellers->findOneBy(['slug' => $slug]); ++$i) {
            $slug = $base.'-'.$i;
        }

        $seller = Seller::open($user, $slug, $name, self::AVATAR_COLORS[crc32($slug) % \count(self::AVATAR_COLORS)]);
        $user->addRole('ROLE_SELLER');
        $this->em->persist($seller);
        $this->em->flush();

        return $seller;
    }

    /** @param list<string> $codes */
    public function createOffer(Seller $seller, int $productId, int $priceCents, array $codes): Offer
    {
        $product = $this->products->find($productId);
        if (null === $product || !$product->isActive()) {
            throw ApiException::validation(['productId' => 'Please pick a product from the list.']);
        }
        if (null !== $this->offers->findOneBy(['product' => $product, 'seller' => $seller])) {
            throw new ApiException(409, 'offer_exists', 'You already sell this product. Add keys to your existing offer instead.');
        }
        self::checkPrice($priceCents);

        $offer = new Offer($product, $seller, $priceCents);
        $this->em->persist($offer);
        $this->em->flush();

        if ([] !== $codes) {
            $this->addKeys($seller, (int) $offer->getId(), $codes);
        }

        return $offer;
    }

    /**
     * Adds keys to an offer and raises its stock by the same number, in one transaction.
     * Codes that this offer already has are skipped.
     *
     * @param list<string> $codes
     *
     * @return array{added: int, skipped: int}
     */
    public function addKeys(Seller $seller, int $offerId, array $codes): array
    {
        if ([] === $codes) {
            throw ApiException::validation(['keys' => 'Paste at least one key.']);
        }
        if (\count($codes) > KeyCodeParser::MAX_PER_UPLOAD) {
            throw ApiException::validation(['keys' => 'You can upload up to '.KeyCodeParser::MAX_PER_UPLOAD.' keys at once.']);
        }

        return $this->em->wrapInTransaction(function () use ($seller, $offerId, $codes): array {
            // Lock the offer row so a purchase cannot change the stock at the same moment.
            $offer = $this->offers->findForUpdate($offerId);
            if (null === $offer || $offer->getSeller()->getId() !== $seller->getId()) {
                throw ApiException::notFound('Offer');
            }

            $existing = $this->db->fetchFirstColumn(
                'SELECT code FROM product_key WHERE offer_id = :offer AND code IN (:codes)',
                ['offer' => $offerId, 'codes' => $codes],
                ['codes' => ArrayParameterType::STRING],
            );
            $new = array_values(array_diff($codes, $existing));

            foreach ($new as $code) {
                $this->em->persist(new ProductKey($offer, $code));
            }
            $offer->increaseStock(\count($new));

            return ['added' => \count($new), 'skipped' => \count($codes) - \count($new)];
        });
    }

    public function updateOffer(Seller $seller, int $offerId, ?int $priceCents, ?bool $active): Offer
    {
        $offer = $this->offers->find($offerId);
        if (null === $offer || $offer->getSeller()->getId() !== $seller->getId()) {
            throw ApiException::notFound('Offer');
        }
        if (null !== $priceCents) {
            self::checkPrice($priceCents);
            $offer->changePrice($priceCents);
        }
        if (null !== $active) {
            $offer->setActive($active);
        }
        $this->em->flush();

        return $offer;
    }

    /** The seller's offers with sales numbers and the cheapest competing price. */
    public function offers(Seller $seller): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT o.id, o.price_cents, o.stock, o.active, o.created_at,
                    p.id AS product_id, p.slug, p.title, p.cover_url, p.msrp_cents, pl.name AS platform, r.name AS region,
                    (SELECT COUNT(*) FROM product_key k WHERE k.offer_id = o.id AND k.status = 'sold') AS sold,
                    (SELECT COALESCE(SUM(oi.unit_price_cents), 0) FROM product_key k JOIN order_item oi ON oi.id = k.order_item_id
                        WHERE k.offer_id = o.id AND k.status = 'sold') AS revenue_cents,
                    (SELECT MIN(o2.price_cents) FROM offer o2 WHERE o2.product_id = o.product_id AND o2.id <> o.id
                        AND o2.active = 1 AND o2.stock > 0) AS lowest_other_cents
             FROM offer o JOIN product p ON p.id = o.product_id
             JOIN platform pl ON pl.id = p.platform_id JOIN region r ON r.id = p.region_id
             WHERE o.seller_id = ?
             ORDER BY o.active DESC, p.title",
            [$seller->getId()],
        );

        return array_map(static fn (array $r) => [
            'id' => (int) $r['id'],
            'priceCents' => (int) $r['price_cents'],
            'stock' => (int) $r['stock'],
            'active' => (bool) $r['active'],
            'sold' => (int) $r['sold'],
            'revenueCents' => (int) $r['revenue_cents'],
            'lowestOtherCents' => null !== $r['lowest_other_cents'] ? (int) $r['lowest_other_cents'] : null,
            'product' => [
                'id' => (int) $r['product_id'],
                'slug' => $r['slug'],
                'title' => $r['title'],
                'coverUrl' => MediaUrl::versioned($r['cover_url']),
                'msrpCents' => (int) $r['msrp_cents'],
                'platform' => $r['platform'],
                'region' => $r['region'],
            ],
        ], $rows);
    }

    public function stats(Seller $seller): array
    {
        $row = $this->db->fetchAssociative(
            "SELECT
                (SELECT COALESCE(SUM(stock), 0) FROM offer WHERE seller_id = :s AND active = 1) AS keys_available,
                (SELECT COUNT(*) FROM offer WHERE seller_id = :s AND active = 1) AS active_offers,
                (SELECT COUNT(*) FROM product_key k JOIN offer o ON o.id = k.offer_id WHERE o.seller_id = :s AND k.status = 'sold') AS keys_sold,
                (SELECT COALESCE(SUM(oi.unit_price_cents), 0) FROM product_key k JOIN offer o ON o.id = k.offer_id
                    JOIN order_item oi ON oi.id = k.order_item_id WHERE o.seller_id = :s AND k.status = 'sold') AS revenue_cents",
            ['s' => $seller->getId()],
        );

        return [
            'keysAvailable' => (int) $row['keys_available'],
            'activeOffers' => (int) $row['active_offers'],
            'keysSold' => (int) $row['keys_sold'],
            'revenueCents' => (int) $row['revenue_cents'],
        ];
    }

    /** Latest sold keys of this seller. Buyers stay anonymous. */
    public function sales(Seller $seller, int $limit = 20): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT k.id, k.sold_at, oi.unit_price_cents, p.title, p.slug, po.reference
             FROM product_key k JOIN offer o ON o.id = k.offer_id JOIN product p ON p.id = o.product_id
             JOIN order_item oi ON oi.id = k.order_item_id JOIN purchase_order po ON po.id = oi.order_id
             WHERE o.seller_id = ? AND k.status = 'sold'
             ORDER BY k.sold_at DESC, k.id DESC LIMIT ".$limit,
            [$seller->getId()],
        );

        return array_map(static fn (array $r) => [
            'keyId' => (int) $r['id'],
            'productTitle' => $r['title'],
            'productSlug' => $r['slug'],
            'priceCents' => (int) $r['unit_price_cents'],
            'orderReference' => $r['reference'],
            'soldAt' => (new \DateTimeImmutable($r['sold_at']))->format(\DATE_ATOM),
        ], $rows);
    }

    public static function presentSeller(Seller $seller): array
    {
        return [
            'slug' => $seller->getSlug(),
            'name' => $seller->getName(),
            'rating' => $seller->getRating(),
            'reviewsCount' => $seller->getReviewsCount(),
            'verified' => $seller->isVerified(),
            'avatarColor' => $seller->getAvatarColor(),
            'joinedAt' => $seller->getJoinedAt()->format('Y-m-d'),
        ];
    }

    private static function checkPrice(int $priceCents): void
    {
        if ($priceCents < 10 || $priceCents > 1_000_000) {
            throw ApiException::validation(['priceCents' => 'Price must be between €0.10 and €10,000.']);
        }
    }
}
