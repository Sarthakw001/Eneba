<?php

namespace App\Tests\Functional;

use App\Service\Media\CoverArt;

final class CatalogTest extends ApiTestCase
{
    public function testHealth(): void
    {
        self::assertSame('ok', $this->api('GET', '/api/health')['status']);
        self::assertSame('ok', $this->api('GET', '/api/health?deep=1')['database']);
    }

    public function testCoverUrlsCarryTheArtVersion(): void
    {
        // A new art version must change every picture URL, so browsers do not show old cached covers.
        $data = $this->api('GET', '/api/products?perPage=3');
        foreach ($data['items'] as $item) {
            self::assertStringEndsWith('.svg?v='.CoverArt::VERSION, $item['coverUrl']);
        }

        $this->client->request('GET', $data['items'][0]['coverUrl']);
        self::assertSame(200, $this->httpStatus());
        self::assertStringContainsString('immutable', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        // Old links without the version are checked again by the browser every time.
        $this->client->request('GET', strtok($data['items'][0]['coverUrl'], '?'));
        self::assertStringContainsString('must-revalidate', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testNavigationHasCategoryGroups(): void
    {
        $data = $this->api('GET', '/api/navigation');
        self::assertNotEmpty($data['links']);
        self::assertSame(['Product types', 'Platforms', 'Genres'], array_column($data['categories'], 'title'));
        foreach ($data['categories'] as $group) {
            self::assertNotEmpty($group['items']);
            foreach ($group['items'] as $item) {
                self::assertStringStartsWith('/store?', $item['url']);
                self::assertGreaterThan(0, $item['count']);
            }
        }
    }

    public function testListHasItemsAndFacets(): void
    {
        $data = $this->api('GET', '/api/products?perPage=5');
        self::assertSame(200, $this->httpStatus());
        self::assertCount(5, $data['items']);
        self::assertGreaterThan(100, $data['total']);
        self::assertNotEmpty($data['facets']['platforms']);
        self::assertNotEmpty($data['facets']['regions']);
    }

    public function testFiltersAndSorting(): void
    {
        $data = $this->api('GET', '/api/products?platform=steam&type=game&priceMax=20&sort=price_asc&perPage=48');
        self::assertNotEmpty($data['items']);
        $prices = array_column($data['items'], 'priceCents');
        $sorted = $prices;
        sort($sorted);
        self::assertSame($sorted, $prices, 'Items must be sorted by price');
        foreach ($data['items'] as $item) {
            self::assertSame('steam', $item['platform']['slug']);
            self::assertSame('game', $item['type']);
            self::assertLessThanOrEqual(2000, $item['priceCents']);
        }
        // The platform facet ignores its own filter, so other platforms still show counts.
        self::assertGreaterThan(1, \count($data['facets']['platforms']));
    }

    public function testSearchCopesWithTypos(): void
    {
        $data = $this->api('GET', '/api/products?q=cyberpnk');
        self::assertSame('relevance', $data['sort']);
        self::assertSame('cyberpunk', $data['didYouMean']);
        self::assertStringStartsWith('Cyberpunk 2077', $data['items'][0]['title']);

        $suggest = $this->api('GET', '/api/search/suggest?q=eldn%20rin');
        self::assertStringStartsWith('Elden Ring', $suggest['items'][0]['title']);

        $partial = $this->api('GET', '/api/search/suggest?q=minecr');
        self::assertStringStartsWith('Minecraft', $partial['items'][0]['title']);

        $alias = $this->api('GET', '/api/search/suggest?q=gta%205');
        self::assertStringStartsWith('Grand Theft Auto V', $alias['items'][0]['title']);

        // A typo must not match words from the platform part of the title ("witchr" is not "Switch").
        $witcher = $this->api('GET', '/api/search/suggest?q=witchr');
        self::assertNotEmpty($witcher['items']);
        foreach ($witcher['items'] as $item) {
            self::assertStringContainsString('Witcher', $item['title']);
        }

        // Platform words still help: the PS5 edition comes first.
        $ps5 = $this->api('GET', '/api/search/suggest?q=elden%20ring%20ps5');
        self::assertStringContainsString('(PS5)', $ps5['items'][0]['title']);

        $none = $this->api('GET', '/api/search/suggest?q=zzzqqqxxx');
        self::assertSame(0, $none['total']);
    }

    public function testProductPageHasOffersSortedByPrice(): void
    {
        $data = $this->api('GET', '/api/products/elden-ring-pc-steam-key-global');
        self::assertSame(200, $this->httpStatus());
        self::assertSame('Elden Ring (PC) Steam Key GLOBAL', $data['product']['title']);
        self::assertGreaterThanOrEqual(2, \count($data['offers']));

        $inStock = array_values(array_filter($data['offers'], static fn ($o) => $o['inStock']));
        self::assertSame($inStock[0]['id'], $data['bestOfferId']);
        $prices = array_column($inStock, 'priceCents');
        $sorted = $prices;
        sort($sorted);
        self::assertSame($sorted, $prices);
        self::assertNotEmpty($data['editions']);

        $this->api('GET', '/api/products/does-not-exist');
        self::assertSame(404, $this->httpStatus());
    }

    public function testHomepageBlocksComeFromBackend(): void
    {
        $layout = $this->api('GET', '/api/homepage');
        self::assertNotEmpty($layout['blocks']);

        foreach ($layout['blocks'] as $block) {
            $data = $this->api('GET', '/api/homepage/blocks/'.$block['key']);
            self::assertSame(200, $this->httpStatus(), $block['key']);
            self::assertSame($block['display'], $data['display']);
            self::assertNotEmpty($data['data'], 'Block '.$block['key'].' has no content');
        }
    }
}
