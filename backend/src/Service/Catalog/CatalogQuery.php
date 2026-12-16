<?php

namespace App\Service\Catalog;

use App\Enum\ProductType;
use App\Service\Search\SearchResult;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Read side of the catalog. Uses plain SQL (Doctrine DBAL) instead of the ORM,
 * because a listing with filters, sorting and facet counts is easier and faster in SQL.
 *
 * A product's price on the store is its cheapest in-stock offer.
 */
class CatalogQuery
{
    private const CARD_COLUMNS = 'p.id, p.slug, p.title, p.type, p.cover_url, p.msrp_cents, p.release_date,
        pl.slug AS platform_slug, pl.name AS platform_name, r.slug AS region_slug, r.name AS region_name,
        o.min_price, o.offer_count';

    private const BASE_FROM = 'FROM product p
        JOIN platform pl ON pl.id = p.platform_id
        JOIN region r ON r.id = p.region_id
        LEFT JOIN (
            SELECT product_id, MIN(price_cents) AS min_price, COUNT(*) AS offer_count
            FROM offer WHERE active = 1 AND stock > 0 GROUP BY product_id
        ) o ON o.product_id = p.id';

    /** Sales of the last 30 days, used by the "popular" sort. */
    private const SALES_JOIN = 'LEFT JOIN (
            SELECT oi.product_id, SUM(oi.quantity) AS sold
            FROM order_item oi JOIN purchase_order po ON po.id = oi.order_id
            WHERE po.status = \'paid\' AND po.paid_at >= :salesSince
            GROUP BY oi.product_id
        ) s ON s.product_id = p.id';

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return array{items: list<array>, total: int, page: int, perPage: int, pages: int, facets: array}
     */
    public function list(CatalogFilters $f, ?SearchResult $search = null): array
    {
        [$where, $params, $types] = $this->where($f, $search);

        $total = (int) $this->db->fetchOne('SELECT COUNT(*) '.self::BASE_FROM.' WHERE '.$where, $params, $types);

        $join = '';
        if ('popular' === $f->sort) {
            $join = self::SALES_JOIN;
            $params['salesSince'] = (new \DateTimeImmutable('-30 days'))->format('Y-m-d H:i:s');
        }

        $sql = 'SELECT '.self::CARD_COLUMNS.' '.self::BASE_FROM.' '.$join.' WHERE '.$where
            .' ORDER BY '.$this->orderBy($f->sort, $search)
            .' LIMIT '.$f->perPage.' OFFSET '.(($f->page - 1) * $f->perPage);

        $items = array_map(ProductCardPresenter::card(...), $this->db->fetchAllAssociative($sql, $params, $types));

        return [
            'items' => $items,
            'total' => $total,
            'page' => $f->page,
            'perPage' => $f->perPage,
            'pages' => (int) max(1, ceil($total / $f->perPage)),
            'facets' => $this->facets($f, $search),
        ];
    }

    /**
     * Product cards for a list of ids, in the same order as the ids.
     *
     * @param list<int> $ids
     *
     * @return list<array>
     */
    public function cardsByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }
        $rows = $this->db->fetchAllAssociative(
            'SELECT '.self::CARD_COLUMNS.' '.self::BASE_FROM.' WHERE p.id IN (:ids) AND p.active = 1',
            ['ids' => $ids],
            ['ids' => ArrayParameterType::INTEGER],
        );
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = ProductCardPresenter::card($row);
        }

        return array_values(array_filter(array_map(static fn (int $id) => $byId[$id] ?? null, $ids)));
    }

    /**
     * Builds the WHERE part. $skip leaves one filter out; that is how facet counts work:
     * the "Platform" counts ignore the platform filter itself, so the buyer can see
     * how many results every other platform would give.
     *
     * @return array{0: string, 1: array, 2: array}
     */
    private function where(CatalogFilters $f, ?SearchResult $search, ?string $skip = null): array
    {
        $sql = ['p.active = 1'];
        $params = [];
        $types = [];

        if (null !== $search) {
            if ($search->isEmpty()) {
                $sql[] = '1 = 0';
            } else {
                $sql[] = 'p.id IN (:searchIds)';
                $params['searchIds'] = $search->ids();
                $types['searchIds'] = ArrayParameterType::INTEGER;
            }
        }
        if ('platform' !== $skip && [] !== $f->platforms) {
            $sql[] = 'pl.slug IN (:platforms)';
            $params['platforms'] = $f->platforms;
            $types['platforms'] = ArrayParameterType::STRING;
        }
        if ('region' !== $skip && [] !== $f->regions) {
            $sql[] = 'r.slug IN (:regions)';
            $params['regions'] = $f->regions;
            $types['regions'] = ArrayParameterType::STRING;
        }
        if ('type' !== $skip && [] !== $f->types) {
            $sql[] = 'p.type IN (:types)';
            $params['types'] = $f->types;
            $types['types'] = ArrayParameterType::STRING;
        }
        if ('genre' !== $skip && [] !== $f->genres) {
            $sql[] = 'EXISTS (SELECT 1 FROM product_genre pg JOIN genre g ON g.id = pg.genre_id WHERE pg.product_id = p.id AND g.slug IN (:genres))';
            $params['genres'] = $f->genres;
            $types['genres'] = ArrayParameterType::STRING;
        }
        if ('price' !== $skip && null !== $f->priceMinCents) {
            $sql[] = 'o.min_price >= :priceMin';
            $params['priceMin'] = $f->priceMinCents;
        }
        if ('price' !== $skip && null !== $f->priceMaxCents) {
            $sql[] = 'o.min_price <= :priceMax';
            $params['priceMax'] = $f->priceMaxCents;
        }
        if ($f->inStockOnly) {
            $sql[] = 'o.min_price IS NOT NULL';
        }

        return [implode(' AND ', $sql), $params, $types];
    }

    private function orderBy(string $sort, ?SearchResult $search): string
    {
        return match ($sort) {
            // FIELD() keeps the order of the search ranking. Ids are integers, so inlining is safe.
            'relevance' => null !== $search && !$search->isEmpty()
                ? 'FIELD(p.id, '.implode(',', array_map('intval', $search->ids())).'), p.id'
                : 'p.popularity DESC, p.id',
            'price_asc' => 'o.min_price IS NULL, o.min_price ASC, p.id',
            'price_desc' => 'o.min_price IS NULL, o.min_price DESC, p.id',
            'discount' => 'o.min_price IS NULL, (o.min_price / p.msrp_cents) ASC, p.id',
            'newest' => 'p.release_date IS NULL, p.release_date DESC, p.id DESC',
            'name' => 'p.title ASC, p.id',
            default => '(p.popularity + COALESCE(s.sold, 0) * 50) DESC, p.id',
        };
    }

    private function facets(CatalogFilters $f, ?SearchResult $search): array
    {
        return [
            'platforms' => $this->facet($f, $search, 'platform', 'pl.slug', 'pl.name', 'GROUP BY pl.id, pl.slug, pl.name ORDER BY MIN(pl.sort_order)', $f->platforms),
            'regions' => $this->facet($f, $search, 'region', 'r.slug', 'r.name', 'GROUP BY r.id, r.slug, r.name ORDER BY MIN(r.sort_order)', $f->regions),
            'types' => $this->typeFacet($f, $search),
            'genres' => $this->genreFacet($f, $search),
            'price' => $this->priceFacet($f, $search),
        ];
    }

    /** @param list<string> $selected */
    private function facet(CatalogFilters $f, ?SearchResult $search, string $skip, string $slugCol, string $nameCol, string $tail, array $selected): array
    {
        [$where, $params, $types] = $this->where($f, $search, $skip);
        $rows = $this->db->fetchAllAssociative(
            "SELECT {$slugCol} AS slug, {$nameCol} AS name, COUNT(*) AS count ".self::BASE_FROM." WHERE {$where} {$tail}",
            $params,
            $types,
        );

        return $this->options($rows, $selected);
    }

    private function typeFacet(CatalogFilters $f, ?SearchResult $search): array
    {
        [$where, $params, $types] = $this->where($f, $search, 'type');
        $counts = $this->db->fetchAllKeyValue('SELECT p.type, COUNT(*) '.self::BASE_FROM." WHERE {$where} GROUP BY p.type", $params, $types);

        $rows = [];
        foreach (ProductType::cases() as $type) {
            $rows[] = ['slug' => $type->value, 'name' => $type->label(), 'count' => (int) ($counts[$type->value] ?? 0)];
        }

        return $this->options($rows, $f->types);
    }

    private function genreFacet(CatalogFilters $f, ?SearchResult $search): array
    {
        [$where, $params, $types] = $this->where($f, $search, 'genre');
        $rows = $this->db->fetchAllAssociative(
            'SELECT g.slug, g.name, COUNT(DISTINCT p.id) AS count '.self::BASE_FROM.'
             JOIN product_genre pg2 ON pg2.product_id = p.id JOIN genre g ON g.id = pg2.genre_id
             WHERE '.$where.' GROUP BY g.id, g.slug, g.name ORDER BY count DESC, g.name',
            $params,
            $types,
        );

        return $this->options($rows, $f->genres);
    }

    private function priceFacet(CatalogFilters $f, ?SearchResult $search): array
    {
        [$where, $params, $types] = $this->where($f, $search, 'price');
        $row = $this->db->fetchAssociative('SELECT MIN(o.min_price) AS min, MAX(o.min_price) AS max '.self::BASE_FROM.' WHERE '.$where, $params, $types);

        return [
            'minCents' => null !== ($row['min'] ?? null) ? (int) $row['min'] : null,
            'maxCents' => null !== ($row['max'] ?? null) ? (int) $row['max'] : null,
        ];
    }

    /**
     * Keeps options that have results, plus the ones the buyer already selected.
     *
     * @param list<string> $selected
     */
    private function options(array $rows, array $selected): array
    {
        $out = [];
        foreach ($rows as $row) {
            $isSelected = \in_array($row['slug'], $selected, true);
            if ((int) $row['count'] > 0 || $isSelected) {
                $out[] = ['slug' => $row['slug'], 'name' => $row['name'], 'count' => (int) $row['count'], 'selected' => $isSelected];
            }
        }

        return $out;
    }
}
