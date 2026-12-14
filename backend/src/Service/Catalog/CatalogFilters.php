<?php

namespace App\Service\Catalog;

use App\Enum\ProductType;
use Symfony\Component\HttpFoundation\Request;

/** Everything the store page can filter and sort by. Built from the URL query string. */
final class CatalogFilters
{
    public const SORTS = ['relevance', 'popular', 'price_asc', 'price_desc', 'discount', 'newest', 'name'];
    public const MAX_PER_PAGE = 48;

    /**
     * @param list<string> $platforms
     * @param list<string> $regions
     * @param list<string> $types
     * @param list<string> $genres
     */
    public function __construct(
        public readonly string $query = '',
        public readonly array $platforms = [],
        public readonly array $regions = [],
        public readonly array $types = [],
        public readonly array $genres = [],
        public readonly ?int $priceMinCents = null,
        public readonly ?int $priceMaxCents = null,
        public readonly bool $inStockOnly = false,
        public readonly string $sort = 'popular',
        public readonly int $page = 1,
        public readonly int $perPage = 24,
    ) {
    }

    /**
     * Example: /api/products?q=elden&platform=steam,xbox&region=global&priceMin=5&priceMax=40&sort=price_asc&page=2
     */
    public static function fromRequest(Request $request): self
    {
        $q = $request->query;
        $query = trim(mb_substr((string) $q->get('q', ''), 0, 100));

        $sort = (string) $q->get('sort', '');
        if (!\in_array($sort, self::SORTS, true) || ('relevance' === $sort && '' === $query)) {
            $sort = '' !== $query ? 'relevance' : 'popular';
        }

        $validTypes = array_map(static fn (ProductType $t) => $t->value, ProductType::cases());

        return new self(
            query: $query,
            platforms: self::list($q->get('platform')),
            regions: self::list($q->get('region')),
            types: array_values(array_intersect(self::list($q->get('type')), $validTypes)),
            genres: self::list($q->get('genre')),
            priceMinCents: self::euros($q->get('priceMin')),
            priceMaxCents: self::euros($q->get('priceMax')),
            inStockOnly: filter_var($q->get('inStock', false), \FILTER_VALIDATE_BOOL),
            sort: $sort,
            page: max(1, min(1000, (int) $q->get('page', 1))),
            perPage: max(1, min(self::MAX_PER_PAGE, (int) $q->get('perPage', 24))),
        );
    }

    public function withoutQuery(): self
    {
        return new self('', $this->platforms, $this->regions, $this->types, $this->genres, $this->priceMinCents, $this->priceMaxCents, $this->inStockOnly, 'popular', $this->page, $this->perPage);
    }

    /** @return list<string> */
    private static function list(mixed $value): array
    {
        if (\is_array($value)) {
            $value = implode(',', $value);
        }
        $items = array_filter(array_map('trim', explode(',', (string) $value)), static fn ($v) => '' !== $v && preg_match('/^[a-z0-9_-]{1,60}$/', $v));

        return array_values(array_unique(\array_slice($items, 0, 20)));
    }

    private static function euros(mixed $value): ?int
    {
        if (null === $value || '' === $value || !is_numeric($value)) {
            return null;
        }

        return max(0, (int) round(((float) $value) * 100));
    }
}
