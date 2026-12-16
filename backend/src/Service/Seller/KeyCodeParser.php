<?php

namespace App\Service\Seller;

/**
 * Reads the keys a seller pastes into the dashboard: one per line (commas and semicolons work too).
 * Codes are made uppercase, checked, and duplicates in the same upload are dropped.
 */
final class KeyCodeParser
{
    public const MAX_PER_UPLOAD = 500;
    private const PATTERN = '/^[A-Z0-9][A-Z0-9-]{3,62}[A-Z0-9]$/';

    /**
     * @param string|list<string> $input
     *
     * @return array{codes: list<string>, invalid: list<string>, duplicates: int}
     */
    public static function parse(string|array $input): array
    {
        $raw = \is_array($input) ? $input : preg_split('/[\r\n,;\t]+/', $input);
        $codes = [];
        $invalid = [];
        $duplicates = 0;

        foreach ($raw ?: [] as $code) {
            $code = strtoupper(trim((string) $code));
            if ('' === $code) {
                continue;
            }
            if (!preg_match(self::PATTERN, $code)) {
                $invalid[] = mb_substr($code, 0, 70);
                continue;
            }
            if (isset($codes[$code])) {
                ++$duplicates;
                continue;
            }
            $codes[$code] = true;
        }

        return ['codes' => array_keys($codes), 'invalid' => $invalid, 'duplicates' => $duplicates];
    }
}
