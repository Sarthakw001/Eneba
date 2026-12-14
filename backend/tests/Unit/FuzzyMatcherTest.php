<?php

namespace App\Tests\Unit;

use App\Service\Catalog\ProductTitle;
use App\Service\Search\FuzzyMatcher;
use App\Service\Search\TextNormalizer;
use App\Service\Search\TokenMatch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FuzzyMatcherTest extends TestCase
{
    public function testDistanceCountsSwapAsOneEdit(): void
    {
        self::assertSame(0, FuzzyMatcher::distance('elden', 'elden'));
        self::assertSame(1, FuzzyMatcher::distance('eldne', 'elden'));      // swap
        self::assertSame(1, FuzzyMatcher::distance('cyberpnk', 'cyberpunk')); // missing letter
        self::assertSame(2, FuzzyMatcher::distance('hogwats', 'hogwartz'));
    }

    public function testDistanceStopsEarly(): void
    {
        self::assertSame(3, FuzzyMatcher::distance('aaaaaaa', 'bbbbbbb', 2));
    }

    #[DataProvider('matchCases')]
    public function testBestMatchKind(string $query, array $tokens, string $expectedKind): void
    {
        self::assertSame($expectedKind, FuzzyMatcher::best($query, $tokens)->kind);
    }

    public static function matchCases(): iterable
    {
        yield 'exact' => ['witcher', ['the', 'witcher', '3'], TokenMatch::EXACT];
        yield 'partial word' => ['minecr', ['minecraft', 'java'], TokenMatch::PREFIX];
        yield 'inside word' => ['craft', ['minecraft'], TokenMatch::CONTAINS];
        yield 'typo' => ['cyberpnk', ['cyberpunk', '2077'], TokenMatch::FUZZY];
        yield 'typo while typing' => ['witchr', ['witcherland'], TokenMatch::FUZZY_PREFIX];
        yield 'numbers must be exact' => ['2078', ['2077'], TokenMatch::NONE];
        yield 'short words need to be exact' => ['gta', ['gtx'], TokenMatch::NONE];
    }

    public function testProductTitleBaseName(): void
    {
        self::assertSame('Elden Ring', ProductTitle::baseName('Elden Ring (PC) Steam Key GLOBAL'));
        self::assertSame('Mario Kart World', ProductTitle::baseName('Mario Kart World (Nintendo Switch 2) eShop Key EUROPE'));
        self::assertSame('Steam Wallet Gift Card 20 EUR Steam', ProductTitle::baseName('Steam Wallet Gift Card 20 EUR Steam Key EUROPE'));
    }

    public function testNormalizer(): void
    {
        self::assertSame('pokemon scarlet', TextNormalizer::normalize('  Pokémon: SCARLET! '));
        self::assertSame(['baldurs', 'gate', '3'], TextNormalizer::tokens("Baldur's Gate 3"));
        self::assertSame('reddeadredemption2', TextNormalizer::compact('Red Dead Redemption 2'));
    }
}
