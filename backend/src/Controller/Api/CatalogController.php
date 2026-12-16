<?php

namespace App\Controller\Api;

use App\Entity\SearchLog;
use App\Http\ApiException;
use App\Http\Revalidate;
use App\Repository\OfferRepository;
use App\Repository\ProductRepository;
use App\Service\Catalog\CatalogFilters;
use App\Service\Catalog\CatalogQuery;
use App\Service\Catalog\ProductCardPresenter;
use App\Service\Media\MediaUrl;
use App\Service\Search\ProductSearch;
use App\Service\Search\TextNormalizer;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogController
{
    public function __construct(
        private readonly CatalogQuery $catalog,
        private readonly ProductSearch $search,
    ) {
    }

    /**
     * Store page: filters, sorting, paging, and search by name.
     * GET /api/products?q=&platform=&region=&type=&genre=&priceMin=&priceMax=&inStock=1&sort=&page=&perPage=.
     */
    #[Route('/api/products', methods: ['GET'])]
    public function list(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $filters = CatalogFilters::fromRequest($request);
        $search = '' !== $filters->query ? $this->search->search($filters->query) : null;

        $result = $this->catalog->list($filters, $search);
        $result['query'] = $filters->query;
        $result['sort'] = $filters->sort;
        $result['didYouMean'] = $search?->didYouMean;

        // Save first-page searches for the "Trending searches" block.
        if (null !== $search && 1 === $filters->page && mb_strlen($filters->query) >= 2) {
            $em->persist(new SearchLog(TextNormalizer::normalize($filters->query), $result['total']));
            $em->flush();
        }

        return new JsonResponse($result);
    }

    /** Search-as-you-type dropdown in the header. */
    #[Route('/api/search/suggest', methods: ['GET'])]
    public function suggest(Request $request): JsonResponse
    {
        $query = trim(mb_substr((string) $request->query->get('q', ''), 0, 100));
        if (mb_strlen($query) < 2) {
            return new JsonResponse(['query' => $query, 'items' => [], 'total' => 0, 'didYouMean' => null]);
        }

        $result = $this->search->search($query);
        $ids = \array_slice($result->ids(), 0, 6);

        return new JsonResponse([
            'query' => $query,
            'items' => $this->catalog->cardsByIds($ids),
            'total' => \count($result->scores),
            'didYouMean' => $result->didYouMean,
        ]);
    }

    /** Product page: details plus all seller offers, so the buyer can compare. */
    #[Route('/api/products/{slug}', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function show(string $slug, Request $request, ProductRepository $products, OfferRepository $offerRepository, Connection $db): Response
    {
        $product = $products->findOneBySlugWithDetails($slug);
        if (null === $product || !$product->isActive()) {
            throw ApiException::notFound('Product');
        }
        $msrp = $product->getMsrpCents();

        $offers = array_map(static fn ($offer) => [
            'id' => $offer->getId(),
            'priceCents' => $offer->getPriceCents(),
            'discountPercent' => ProductCardPresenter::discount($offer->getPriceCents(), $msrp),
            'stock' => $offer->getStock(),
            'inStock' => $offer->isBuyable(),
            'seller' => [
                'slug' => $offer->getSeller()->getSlug(),
                'name' => $offer->getSeller()->getName(),
                'rating' => $offer->getSeller()->getRating(),
                'reviewsCount' => $offer->getSeller()->getReviewsCount(),
                'verified' => $offer->getSeller()->isVerified(),
                'avatarColor' => $offer->getSeller()->getAvatarColor(),
            ],
        ], $offerRepository->findForProduct($product));

        // "Featured offer": cheapest in-stock offer; ties go to the better rated seller (list is sorted that way).
        $best = null;
        foreach ($offers as $offer) {
            if ($offer['inStock']) {
                $best = $offer['id'];
                break;
            }
        }

        // Same game on other platforms / regions.
        $editionIds = $db->fetchFirstColumn(
            'SELECT id FROM product WHERE game_group = ? AND id <> ? AND active = 1 ORDER BY popularity DESC LIMIT 8',
            [$product->getGameGroup(), $product->getId()],
        );
        // Similar products: other games that share the most genres. One edition per game (the most popular).
        $similarIds = $db->fetchFirstColumn(
            'SELECT p.id FROM product p JOIN product_genre pg ON pg.product_id = p.id
             WHERE pg.genre_id IN (SELECT genre_id FROM product_genre WHERE product_id = ?)
               AND p.game_group <> ? AND p.active = 1
               AND p.popularity = (SELECT MAX(p2.popularity) FROM product p2 WHERE p2.game_group = p.game_group)
             GROUP BY p.id, p.popularity ORDER BY COUNT(*) DESC, p.popularity DESC LIMIT 10',
            [$product->getId(), $product->getGameGroup()],
        );

        $response = new JsonResponse([
            'product' => [
                'id' => $product->getId(),
                'slug' => $product->getSlug(),
                'title' => $product->getTitle(),
                'type' => $product->getType()->value,
                'typeLabel' => $product->getType()->label(),
                'description' => $product->getDescription(),
                'coverUrl' => MediaUrl::versioned($product->getCoverUrl()),
                'developer' => $product->getDeveloper(),
                'publisher' => $product->getPublisher(),
                'releaseDate' => $product->getReleaseDate()?->format('Y-m-d'),
                'msrpCents' => $msrp,
                'currency' => 'EUR',
                'platform' => [
                    'slug' => $product->getPlatform()->getSlug(),
                    'name' => $product->getPlatform()->getName(),
                    'activationHint' => $product->getPlatform()->getActivationHint(),
                ],
                'region' => [
                    'slug' => $product->getRegion()->getSlug(),
                    'name' => $product->getRegion()->getName(),
                    'description' => $product->getRegion()->getDescription(),
                ],
                'genres' => array_values(array_map(static fn ($g) => ['slug' => $g->getSlug(), 'name' => $g->getName()], $product->getGenres()->toArray())),
            ],
            'offers' => $offers,
            'bestOfferId' => $best,
            'editions' => $this->catalog->cardsByIds(array_map('intval', $editionIds)),
            'similar' => $this->catalog->cardsByIds(array_map('intval', $similarIds)),
        ]);

        // The product page asks again every few seconds for live stock and prices.
        return Revalidate::apply($response, $request, public: false);
    }
}
