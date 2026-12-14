<?php

namespace App\Service\Search;

/** Turns any text into simple lowercase ASCII words, so "Pokémon: Scarlet!" becomes "pokemon scarlet". */
final class TextNormalizer
{
    private static ?\Transliterator $transliterator = null;

    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text);

        self::$transliterator ??= \Transliterator::create('Any-Latin; Latin-ASCII') ?: null;
        if (null !== self::$transliterator) {
            $text = (string) self::$transliterator->transliterate($text);
        }

        // "Assassin's" -> "assassins" (no extra token for the "s")
        $text = str_replace(["'", '’', '`'], '', $text);
        $text = (string) preg_replace('/[^a-z0-9]+/', ' ', $text);

        return trim($text);
    }

    /** @return list<string> unique words in order */
    public static function tokens(string $text): array
    {
        $normalized = self::normalize($text);

        return '' === $normalized ? [] : array_values(array_unique(explode(' ', $normalized)));
    }

    /** Text without spaces. Helps with "reddead" vs "Red Dead". */
    public static function compact(string $text): string
    {
        return str_replace(' ', '', self::normalize($text));
    }
}
