<?php

namespace App\Tests\Functional;

use App\Command\SeedCommand;

/** Admin panel: products, banners and homepage blocks change the shop right away. */
final class AdminTest extends ApiTestCase
{
    public function testOnlyAdminsGetIn(): void
    {
        $buyer = $this->login(SeedCommand::DEMO_EMAIL, SeedCommand::DEMO_PASSWORD);
        $this->api('GET', '/api/admin/overview', null, $buyer);
        self::assertSame(403, $this->httpStatus());

        $this->api('GET', '/api/admin/overview');
        self::assertSame(401, $this->httpStatus());

        $admin = $this->login(SeedCommand::ADMIN_EMAIL, SeedCommand::ADMIN_PASSWORD);
        $overview = $this->api('GET', '/api/admin/overview', null, $admin);
        self::assertSame(200, $this->httpStatus());
        self::assertGreaterThan(100, $overview['stats']['active_products']);
    }

    public function testCreateEditHideProduct(): void
    {
        $admin = $this->login(SeedCommand::ADMIN_EMAIL, SeedCommand::ADMIN_PASSWORD);
        $product = $this->api('POST', '/api/admin/products', [
            'title' => 'Test Quest Adventure (PC) Steam Key GLOBAL', 'type' => 'game', 'platform' => 'steam', 'region' => 'global',
            'genres' => ['adventure'], 'msrpCents' => 2999, 'description' => 'A test game made in a test.', 'releaseDate' => '2026-01-15',
        ], $admin)['product'];
        self::assertSame(201, $this->httpStatus());

        // Visible in search (with a typo) and on its product page.
        self::assertSame($product['slug'], $this->api('GET', '/api/search/suggest?q=tset%20quest')['items'][0]['slug']);
        $this->api('GET', '/api/products/'.$product['slug']);
        self::assertSame(200, $this->httpStatus());

        $edited = $this->api('PUT', '/api/admin/products/'.$product['id'], ['msrpCents' => 3499, 'description' => 'Now with a new description.'] + $product, $admin)['product'];
        self::assertSame(3499, $edited['msrpCents']);

        $this->api('PATCH', '/api/admin/products/'.$product['id'], ['active' => false], $admin);
        $this->api('GET', '/api/products/'.$product['slug']);
        self::assertSame(404, $this->httpStatus(), 'Hidden products are not shown');
        self::assertSame(0, $this->api('GET', '/api/search/suggest?q=test%20quest%20adventure')['total']);

        $errors = $this->api('POST', '/api/admin/products', ['title' => 'x', 'type' => 'nope'], $admin);
        self::assertSame(422, $this->httpStatus());
        self::assertArrayHasKey('type', $errors['error']['details']['fields']);
    }

    public function testBannersAndBlocksChangeTheHomepage(): void
    {
        $admin = $this->login(SeedCommand::ADMIN_EMAIL, SeedCommand::ADMIN_PASSWORD);

        $banner = $this->api('POST', '/api/admin/banners', [
            'placement' => 'main', 'title' => 'Test Campaign', 'ctaLabel' => 'Go', 'ctaUrl' => '/store?sort=discount',
            'imageUrl' => '/media/banners/test-campaign.svg', 'position' => 0, 'active' => true,
        ], $admin)['banner'];
        self::assertSame('Test Campaign', $this->api('GET', '/api/homepage/blocks/hero')['data']['main'][0]['title']);

        $this->api('POST', '/api/admin/banners', ['placement' => 'main', 'title' => 'Bad', 'ctaLabel' => 'Go', 'ctaUrl' => 'javascript:alert(1)', 'imageUrl' => '/media/banners/x.svg'], $admin);
        self::assertSame(422, $this->httpStatus());

        $this->api('DELETE', '/api/admin/banners/'.$banner['id'], null, $admin);
        self::assertNotSame('Test Campaign', $this->api('GET', '/api/homepage/blocks/hero')['data']['main'][0]['title']);

        $blocks = $this->api('GET', '/api/admin/homepage-blocks', null, $admin)['blocks'];
        $deals = array_values(array_filter($blocks, static fn ($b) => 'hot-deals' === $b['blockKey']))[0];
        $this->api('PUT', '/api/admin/homepage-blocks/'.$deals['id'], ['title' => 'Crazy deals', 'enabled' => true, 'settings' => ['limit' => 3]], $admin);
        $block = $this->api('GET', '/api/homepage/blocks/hot-deals');
        self::assertSame('Crazy deals', $block['title']);
        self::assertCount(3, $block['data']['products']);

        $this->api('PUT', '/api/admin/homepage-blocks/'.$deals['id'], ['title' => 'Crazy deals', 'enabled' => false, 'settings' => ['limit' => 3]], $admin);
        self::assertNotContains('hot-deals', array_column($this->api('GET', '/api/homepage')['blocks'], 'key'));
        $this->api('PUT', '/api/admin/homepage-blocks/'.$deals['id'], ['title' => 'Hot deals', 'enabled' => true, 'settings' => ['limit' => 10, 'minDiscountPercent' => 50]], $admin);
    }

    public function testVerifySeller(): void
    {
        $admin = $this->login(SeedCommand::ADMIN_EMAIL, SeedCommand::ADMIN_PASSWORD);
        $sellers = $this->api('GET', '/api/admin/sellers', null, $admin)['sellers'];
        $unverified = array_values(array_filter($sellers, static fn ($s) => !$s['verified']))[0];

        $result = $this->api('PATCH', '/api/admin/sellers/'.$unverified['id'], ['verified' => true], $admin);
        self::assertTrue($result['seller']['verified']);
    }
}
