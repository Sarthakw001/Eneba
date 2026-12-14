<?php

namespace App\Service\Search;

final class SearchResult
{
    /**
     * @param array<int, float> $scores product id => relevance, best first
     */
    public function __construct(
        public readonly string $query,
        public readonly array $scores,
        public readonly ?string $didYouMean = null,
    ) {
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_keys($this->scores);
    }

    public function isEmpty(): bool
    {
        return [] === $this->scores;
    }
}
