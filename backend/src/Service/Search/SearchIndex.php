<?php

namespace App\Service\Search;

use App\Service\Catalog\ProductTitle;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * A small in-memory search index of all products, cached for a few minutes.
 *
 * Why not a search engine? The catalog has a few hundred products, so scanning
 * them in PHP takes about a millisecond. For a real catalog (millions of products)
 * this class would be replaced by Meilisearch/Elasticsearch behind the same
 * ProductSearch API.
 */
class SearchIndex
{
    private const CACHE_KEY = 'search_index_v3';

    public function __construct(
        private readonly Connection $db,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return list<array{id:int, normalized:string, compact:string, tokens:list<string>, extra:list<string>, popularity:int}>
     */
    public function documents(): array
    {
        return $this->cache->get(self::CACHE_KEY, function (ItemInterface $item): array {
            $item->expiresAfter(300);

            return $this->build();
        });
    }

    public function invalidate(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }

    /** @return list<array{id:int, normalized:string, compact:string, tokens:list<string>, extra:list<string>, popularity:int}> */
    private function build(): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT p.id, p.title, p.search_aliases, p.popularity, pl.slug AS platform_slug, pl.name AS platform_name,
                    r.name AS region_name,
                    (SELECT GROUP_CONCAT(g.name SEPARATOR \' \') FROM product_genre pg JOIN genre g ON g.id = pg.genre_id WHERE pg.product_id = p.id) AS genres
             FROM product p
             JOIN platform pl ON pl.id = p.platform_id
             JOIN region r ON r.id = p.region_id
             WHERE p.active = 1'
        );

        $docs = [];
        foreach ($rows as $row) {
            // Main words: the product name and its aliases ("Elden Ring", "gta 5").
            $titleTokens = TextNormalizer::tokens(ProductTitle::baseName($row['title']).' '.str_replace(',', ' ', (string) $row['search_aliases']));
            // Secondary words: device, store, region and genres ("pc", "steam", "global", "rpg").
            // They match with less weight, so "witchr" finds "Witcher" and not every "(Nintendo Switch)" game.
            $extra = TextNormalizer::tokens($row['title'].' '.$row['platform_slug'].' '.$row['platform_name'].' '.$row['region_name'].' '.($row['genres'] ?? ''));
            $docs[] = [
                'id' => (int) $row['id'],
                'normalized' => TextNormalizer::normalize($row['title']),
                'compact' => TextNormalizer::compact($row['title'].' '.$row['search_aliases']),
                'tokens' => $titleTokens,
                'extra' => array_values(array_diff($extra, $titleTokens)),
                'popularity' => (int) $row['popularity'],
            ];
        }

        return $docs;
    }
}
