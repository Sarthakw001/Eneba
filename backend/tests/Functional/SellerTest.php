<?php

namespace App\Tests\Functional;

use App\Command\SeedCommand;

/** Seller dashboard: stock and prices set by a seller show up for buyers right away. */
final class SellerTest extends ApiTestCase
{
    public function testUploadingKeysRaisesStock(): void
    {
        $token = $this->login(SeedCommand::SELLER_EMAIL, SeedCommand::SELLER_PASSWORD);
        $offer = $this->api('GET', '/api/seller/dashboard', null, $token)['offers'][0];
        $before = $this->offerOnPage($offer['product']['slug'], $offer['id']);

        $result = $this->api('POST', '/api/seller/offers/'.$offer['id'].'/keys', ['keys' => "TEST1-AAAAA-11111\ntest1-aaaaa-22222\nTEST1-AAAAA-11111\nnot a key!"], $token);
        self::assertSame(2, $result['added']);
        self::assertSame(1, $result['duplicatesInUpload']);
        self::assertSame(['NOT A KEY!'], $result['invalid']);

        $after = $this->offerOnPage($offer['product']['slug'], $offer['id']);
        self::assertSame(($before['stock'] ?? 0) + 2, $after['stock']);

        // The same code twice for one offer is skipped.
        $again = $this->api('POST', '/api/seller/offers/'.$offer['id'].'/keys', ['keys' => 'TEST1-AAAAA-11111'], $token);
        self::assertSame(0, $again['added']);
        self::assertSame(1, $again['skipped']);
    }

    public function testPriceChangeAndPause(): void
    {
        $token = $this->login(SeedCommand::SELLER_EMAIL, SeedCommand::SELLER_PASSWORD);
        $offer = $this->api('GET', '/api/seller/dashboard', null, $token)['offers'][1];
        $slug = $offer['product']['slug'];

        $this->api('PATCH', '/api/seller/offers/'.$offer['id'], ['priceCents' => 111], $token);
        self::assertSame(111, $this->offerOnPage($slug, $offer['id'])['priceCents']);

        $this->api('PATCH', '/api/seller/offers/'.$offer['id'], ['active' => false], $token);
        self::assertNull($this->offerOnPage($slug, $offer['id']), 'Paused offers are not shown to buyers');

        $this->api('PATCH', '/api/seller/offers/'.$offer['id'], ['active' => true], $token);
        self::assertNotNull($this->offerOnPage($slug, $offer['id']));

        $this->api('PATCH', '/api/seller/offers/'.$offer['id'], ['priceCents' => 1], $token);
        self::assertSame(422, $this->httpStatus());
    }

    public function testNewUserOpensShopListsProductAndSells(): void
    {
        $sellerToken = $this->registerUser();
        $this->api('GET', '/api/seller/dashboard', null, $sellerToken);
        self::assertSame(403, $this->httpStatus());

        $shop = $this->api('POST', '/api/seller/shop', ['name' => 'Test Shop '.bin2hex(random_bytes(3))], $sellerToken);
        self::assertSame(201, $this->httpStatus());
        self::assertContains('ROLE_SELLER', $shop['user']['roles']);

        $product = $this->api('GET', '/api/products/stardew-valley-pc-steam-key-global')['product'];
        $created = $this->api('POST', '/api/seller/offers', ['productId' => $product['id'], 'priceCents' => 99, 'keys' => "SHOP1-AAAAA-AAAAA\nSHOP1-BBBBB-BBBBB"], $sellerToken);
        self::assertSame(201, $this->httpStatus(), json_encode($created));
        self::assertSame(2, $created['added']);

        // Cheapest offer now, so it becomes the featured offer.
        $page = $this->api('GET', '/api/products/stardew-valley-pc-steam-key-global');
        self::assertSame($created['offerId'], $page['bestOfferId']);

        // Listing the same product twice is not allowed.
        $this->api('POST', '/api/seller/offers', ['productId' => $product['id'], 'priceCents' => 500], $sellerToken);
        self::assertSame(409, $this->httpStatus());

        // A buyer buys one key: the seller sees the sale and the stock goes down.
        $buyer = $this->registerUser();
        $order = $this->api('POST', '/api/orders', ['items' => [['offerId' => $created['offerId'], 'quantity' => 1]]], $buyer)['order'];
        $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $buyer);

        $dashboard = $this->api('GET', '/api/seller/dashboard', null, $sellerToken);
        self::assertSame(1, $dashboard['stats']['keysSold']);
        self::assertSame(99, $dashboard['stats']['revenueCents']);
        self::assertSame(1, $dashboard['offers'][0]['stock']);
        self::assertSame($order['reference'], $dashboard['sales'][0]['orderReference']);
    }

    public function testSellerCannotTouchOtherOffers(): void
    {
        $token = $this->login(SeedCommand::SELLER_EMAIL, SeedCommand::SELLER_PASSWORD);
        $mine = array_column($this->api('GET', '/api/seller/dashboard', null, $token)['offers'], 'id');

        $page = $this->api('GET', '/api/products/elden-ring-pc-steam-key-global');
        foreach ($page['offers'] as $offer) {
            if (!\in_array($offer['id'], $mine, true)) {
                $this->api('PATCH', '/api/seller/offers/'.$offer['id'], ['priceCents' => 100], $token);
                self::assertSame(404, $this->httpStatus());
                $this->api('POST', '/api/seller/offers/'.$offer['id'].'/keys', ['keys' => 'HACK1-AAAAA-AAAAA'], $token);
                self::assertSame(404, $this->httpStatus());

                return;
            }
        }
        self::fail('Expected an offer of another seller');
    }
}
