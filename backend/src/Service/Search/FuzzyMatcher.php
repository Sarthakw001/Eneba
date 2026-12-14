<?php

namespace App\Service\Search;

/**
 * Compares one search word with the words of a product name.
 *
 * Scores (higher is better):
 *   exact match        1.00   "elden"    = "elden"
 *   prefix             0.90   "mine"     -> "minecraft"     (partial name)
 *   contains           0.65   "craft"    -> "minecraft"
 *   typo               0.80 - 0.12 per edit   "cyberpnk" -> "cyberpunk"
 *   typo in a prefix   0.62 - 0.10 per edit   "witchr"   -> "witcher..."
 *
 * Typos are measured with the Damerau-Levenshtein distance (optimal string alignment),
 * so a swap of two letters ("eldne") counts as one edit.
 */
final class FuzzyMatcher
{
    /**
     * How many typos we accept for a word of this length.
     * Short words get no typo tolerance, otherwise "gta" would match half the catalog.
     */
    public static function maxEdits(string $word, bool $multiWordQuery): int
    {
        if (preg_match('/\d/', $word)) {
            return 0; // numbers must be right: "2" must not find "3"
        }
        $len = \strlen($word);

        return match (true) {
            $len <= 2 => 0,
            3 === $len => $multiWordQuery ? 1 : 0,
            $len <= 6 => 1,
            default => 2,
        };
    }

    /** @param list<string> $tokens */
    public static function best(string $query, array $tokens, bool $multiWordQuery = false): TokenMatch
    {
        $best = TokenMatch::none();
        $qLen = \strlen($query);
        $maxEdits = self::maxEdits($query, $multiWordQuery);

        foreach ($tokens as $token) {
            if ($token === $query) {
                return new TokenMatch(1.0, TokenMatch::EXACT, $token);
            }

            $candidate = TokenMatch::none();
            $tLen = \strlen($token);

            if ($qLen >= 2 && str_starts_with($token, $query)) {
                $candidate = new TokenMatch(0.9, TokenMatch::PREFIX, $token);
            } elseif ($qLen >= 3 && str_contains($token, $query)) {
                $candidate = new TokenMatch(0.65, TokenMatch::CONTAINS, $token);
            } elseif ($maxEdits > 0) {
                if (abs($tLen - $qLen) <= $maxEdits) {
                    $d = self::distance($query, $token, $maxEdits);
                    if ($d <= $maxEdits) {
                        $candidate = new TokenMatch(0.8 - 0.12 * $d, TokenMatch::FUZZY, $token);
                    }
                }
                // The user may still be typing: compare with the start of a longer word.
                if (0.0 === $candidate->score && $tLen > $qLen && $qLen >= 4) {
                    $d = self::distance($query, substr($token, 0, $qLen), $maxEdits);
                    if ($d <= $maxEdits) {
                        $candidate = new TokenMatch(0.62 - 0.1 * $d, TokenMatch::FUZZY_PREFIX, $token);
                    }
                }
            }

            if ($candidate->score > $best->score) {
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * Optimal string alignment distance (Levenshtein + swapped neighbours).
     * Stops early and returns $max + 1 when the distance is already too big.
     */
    public static function distance(string $a, string $b, int $max = \PHP_INT_MAX): int
    {
        $la = \strlen($a);
        $lb = \strlen($b);
        if (abs($la - $lb) > $max) {
            return $max + 1;
        }
        if (0 === $la) {
            return $lb;
        }
        if (0 === $lb) {
            return $la;
        }

        $prevPrev = [];
        $prev = range(0, $lb);
        for ($i = 1; $i <= $la; ++$i) {
            $cur = [$i];
            $rowMin = $i;
            for ($j = 1; $j <= $lb; ++$j) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $value = min($prev[$j] + 1, $cur[$j - 1] + 1, $prev[$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $value = min($value, $prevPrev[$j - 2] + 1);
                }
                $cur[$j] = $value;
                $rowMin = min($rowMin, $value);
            }
            if ($rowMin > $max) {
                return $max + 1;
            }
            $prevPrev = $prev;
            $prev = $cur;
        }

        return $prev[$lb];
    }
}
