<?php

namespace App\Service\Catalog;

/**
 * Product titles follow Eneba's format: "Elden Ring (PC) Steam Key GLOBAL".
 * This helper gets the plain name back ("Elden Ring").
 */
final class ProductTitle
{
    public static function baseName(string $title): string
    {
        // "Name (PC) Steam Key GLOBAL" -> "Name"
        $name = (string) preg_replace('/\s*\((PC|Mac|PS4|PS5|Xbox[^)]*|Nintendo Switch[^)]*)\).*$/i', '', $title);
        // "Steam Wallet Gift Card 20 EUR Steam Key EUROPE" -> "Steam Wallet Gift Card 20 EUR Steam"
        $name = (string) preg_replace('/\s+Key\s+[A-Z][A-Z ]*$/', '', $name);

        return trim($name);
    }
}
