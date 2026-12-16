<?php

namespace App\Tests\Unit;

use App\Service\Media\CoverArt;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Generated covers must never have text that runs out of its space (e.g. "12 Months" on a card). */
final class CoverArtTest extends TestCase
{
    public static function covers(): iterable
    {
        yield 'subscription 12 months' => ['PlayStation Plus Essential 12 Months PSN Key EUROPE', 'subscription', 'PlayStation Network'];
        yield 'subscription 3 months' => ['Xbox Game Pass Ultimate 3 Months Xbox Live Key GLOBAL', 'subscription', 'Xbox Live'];
        yield 'gift card' => ['Steam Wallet Gift Card 50 EUR Steam Key EUROPE', 'gift card', 'Steam'];
        yield 'points' => ['Fortnite 2800 V-Bucks Epic Games Key GLOBAL', 'game points', 'Epic Games'];
        yield 'long brand' => ['Some Card 25 EUR Key GLOBAL', 'gift card', 'Rockstar Games Launcher Extra Long Name'];
        yield 'long game name' => ['The Legend of Zelda: Tears of the Kingdom (Nintendo Switch) eShop Key EUROPE', 'game', 'Nintendo eShop'];
        yield 'long single word' => ['Supercalifragilisticexpialidocious (PC) Steam Key GLOBAL', 'game', 'Steam'];
    }

    #[DataProvider('covers')]
    public function testTextFitsInsideItsSpace(string $title, string $type, string $platform): void
    {
        $svg = (new CoverArt())->cover('test-'.md5($title), $title, $type, $platform);
        $xml = simplexml_load_string($svg);
        self::assertNotFalse($xml, 'Cover must be valid SVG');

        $xml->registerXPathNamespace('s', 'http://www.w3.org/2000/svg');
        foreach ($xml->xpath('//s:text') as $text) {
            $x = (float) $text['x'];
            $content = (string) $text;
            $width = isset($text['textLength'])
                ? (float) $text['textLength']
                : CoverArt::estimateWidth($content, (float) $text['font-size'], (float) ($text['letter-spacing'] ?? 0));

            if ('end' === (string) $text['text-anchor']) {
                self::assertGreaterThanOrEqual(10, $x - $width, "\"{$content}\" runs out on the left");
            } else {
                // Text inside the card face must stay inside the card (x 34..266), other text inside the cover.
                $limit = $x >= 54 && str_contains($svg, 'rx="14"') ? 266 : 290;
                self::assertLessThanOrEqual($limit, $x + $width, "\"{$content}\" runs out on the right");
            }
        }
    }

    public function testMonthsUseASmallerFontThanBefore(): void
    {
        // The old covers drew "12 Months" at 54px, which was wider than the card.
        $svg = (new CoverArt())->cover('ps-plus', 'PlayStation Plus Essential 12 Months PSN Key EUROPE', 'subscription', 'PlayStation Network');
        self::assertMatchesRegularExpression('/font-size="(\d+)"[^>]*>12 Months</', $svg);
        preg_match('/font-size="(\d+)"[^>]*>12 Months</', $svg, $m);
        self::assertLessThanOrEqual(40, (int) $m[1]);
        self::assertLessThanOrEqual(192, CoverArt::estimateWidth('12 Months', (float) $m[1]));
    }

    public function testValueAndUnit(): void
    {
        self::assertSame(['12 Months', ''], CoverArt::valueAndUnit('PlayStation Plus Essential 12 Months'));
        self::assertSame(['3 Months', ''], CoverArt::valueAndUnit('Xbox Game Pass Ultimate 3 Months'));
        self::assertSame(['€20', 'GIFT CARD'], CoverArt::valueAndUnit('Steam Wallet Gift Card 20 EUR'));
        self::assertSame(['2,800', 'V-BUCKS'], CoverArt::valueAndUnit('Fortnite 2800 V-Bucks'));
        self::assertSame(['2,800', 'FC POINTS'], CoverArt::valueAndUnit('EA SPORTS FC 25 2800 FC Points'));
        self::assertSame(['1,000', 'ROBUX'], CoverArt::valueAndUnit('Roblox Gift Card 1000 Robux'));
    }
}
