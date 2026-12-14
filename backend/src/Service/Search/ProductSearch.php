<?php

namespace App\Service\Search;

/**
 * Finds products by name. Copes with typos ("cyberpnuk"), partial words ("minecr"),
 * missing spaces ("reddead"), aliases ("gta 5") and platform/genre words ("rpg", "xbox").
 */
class ProductSearch
{
    /** Words that do not help to find a product. Ignored when the query has other words. */
    private const STOP_WORDS = ['the', 'of', 'a', 'an', 'and', 'key', 'keys', 'cd', 'code', 'game', 'games', 'edition', 'buy', 'cheap', 'for'];

    private const MIN_SCORE = 0.45;
    private const MAX_RESULTS = 500;

    public function __construct(private readonly SearchIndex $index)
    {
    }

    public function search(string $query): SearchResult
    {
        $words = \array_slice(TextNormalizer::tokens($query), 0, 8);
        $important = array_values(array_diff($words, self::STOP_WORDS));
        if ([] !== $important) {
            $words = $important;
        }
        if ([] === $words) {
            return new SearchResult($query, []);
        }

        $count = \count($words);
        $multiWord = $count > 1;
        $compactQuery = implode('', $words);
        $phrase = implode(' ', $words);
        // With 3+ words we forgive one word that matches nothing.
        $required = $count <= 2 ? $count : $count - 1;

        /** @var array<string, TokenMatch> $bestPerWord best title match of every word over the whole catalog */
        $bestPerWord = [];
        $scores = [];

        foreach ($this->index->documents() as $doc) {
            $sum = 0.0;
            $matched = 0;

            foreach ($words as $word) {
                $title = FuzzyMatcher::best($word, $doc['tokens'], $multiWord);
                $extra = FuzzyMatcher::best($word, $doc['extra'], $multiWord);
                // Platform, region and genre words count less than words in the name.
                $score = max($title->score, $extra->score * 0.6);

                if ($score > 0) {
                    ++$matched;
                    $sum += $score;
                }
                if (!isset($bestPerWord[$word]) || $title->score > $bestPerWord[$word]->score) {
                    $bestPerWord[$word] = $title;
                }
            }

            // "reddead" or "witcher3": compare without spaces.
            if (\strlen($compactQuery) >= 4 && str_contains($doc['compact'], $compactQuery)) {
                $sum = max($sum, 0.85 * $count);
                $matched = $count;
            }

            if ($matched < $required) {
                continue;
            }

            $score = $sum / $count;
            if (str_starts_with($doc['normalized'], $phrase)) {
                $score += 0.1; // the name starts with exactly what was typed
            }
            if ($score < self::MIN_SCORE) {
                continue;
            }

            // Popularity only breaks ties between equally good matches.
            $scores[$doc['id']] = round($score + min($doc['popularity'], 10000) / 1_000_000, 6);
        }

        arsort($scores);
        $scores = \array_slice($scores, 0, self::MAX_RESULTS, true);

        return new SearchResult($query, $scores, $this->suggestion($words, $bestPerWord));
    }

    /**
     * Builds "Did you mean ...?" when a word only matched through a typo fix.
     *
     * @param list<string>              $words
     * @param array<string, TokenMatch> $bestPerWord
     */
    private function suggestion(array $words, array $bestPerWord): ?string
    {
        $changed = false;
        $fixed = [];
        foreach ($words as $word) {
            $match = $bestPerWord[$word] ?? TokenMatch::none();
            if ($match->isTypoFix() && null !== $match->token) {
                $fixed[] = $match->token;
                $changed = true;
            } else {
                $fixed[] = $word;
            }
        }

        return $changed ? implode(' ', $fixed) : null;
    }
}
