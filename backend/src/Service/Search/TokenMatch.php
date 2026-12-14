<?php

namespace App\Service\Search;

/** How well one search word matched one word of a product. */
final class TokenMatch
{
    public const NONE = 'none';
    public const EXACT = 'exact';
    public const PREFIX = 'prefix';
    public const CONTAINS = 'contains';
    public const FUZZY = 'fuzzy';
    public const FUZZY_PREFIX = 'fuzzy_prefix';

    public function __construct(
        public readonly float $score,
        public readonly string $kind,
        public readonly ?string $token = null,
    ) {
    }

    public static function none(): self
    {
        return new self(0.0, self::NONE);
    }

    public function isTypoFix(): bool
    {
        return self::FUZZY === $this->kind || self::FUZZY_PREFIX === $this->kind;
    }
}
