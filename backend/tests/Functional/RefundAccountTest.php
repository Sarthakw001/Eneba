<?php

namespace App\Tests\Functional;

final class RefundAccountTest extends ApiTestCase
{
    public function testRefundPutsKeyBackOnSale(): void
    {
        $buyer = $this->registerUser();
        $offer = $this->bestOffer('hades-pc-steam-key-global');
        $order = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => 2]]], $buyer)['order'];
        $paid = $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $buyer)['order'];
        [$first, $second] = $paid['items'][0]['keys'];
        self::assertTrue($first['refundable']);
        $stockAfterSale = $this->offerOnPage('hades-pc-steam-key-global', $offer['id'])['stock'];

        // A revealed key cannot be refunded.
        $this->api('POST', '/api/orders/'.$order['reference'].'/keys/'.$second['id'].'/reveal', null, $buyer);
        $error = $this->api('POST', '/api/orders/'.$order['reference'].'/keys/'.$second['id'].'/refund', null, $buyer);
        self::assertSame(409, $this->httpStatus());
        self::assertSame('key_revealed', $error['error']['code']);

        // An unrevealed key is refunded and goes back on sale.
        $refunded = $this->api('POST', '/api/orders/'.$order['reference'].'/keys/'.$first['id'].'/refund', null, $buyer)['order'];
        self::assertSame('paid', $refunded['status']);
        self::assertSame($offer['priceCents'], $refunded['refundedCents']);
        self::assertCount(1, $refunded['items'][0]['keys']);
        self::assertCount(1, $refunded['items'][0]['refunds']);
        self::assertSame($stockAfterSale + 1, $this->offerOnPage('hades-pc-steam-key-global', $offer['id'])['stock']);

        // Somebody else cannot refund it.
        $other = $this->registerUser();
        $this->api('POST', '/api/orders/'.$order['reference'].'/keys/'.$second['id'].'/refund', null, $other);
        self::assertSame(404, $this->httpStatus());
    }

    public function testFullRefundMarksOrderRefunded(): void
    {
        $buyer = $this->registerUser();
        $offer = $this->bestOffer('terraria-pc-steam-key-global');
        $order = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => 1]]], $buyer)['order'];
        $paid = $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $buyer)['order'];

        $result = $this->api('POST', '/api/orders/'.$order['reference'].'/keys/'.$paid['items'][0]['keys'][0]['id'].'/refund', null, $buyer)['order'];
        self::assertSame('refunded', $result['status']);

        $account = $this->api('GET', '/api/account', null, $buyer);
        self::assertSame($offer['priceCents'], $account['stats']['refundedCents']);
        self::assertSame(0, $account['stats']['spentCents']);
    }

    public function testChangeNameAndPassword(): void
    {
        $email = 'acc'.bin2hex(random_bytes(3)).'@test.dev';
        $this->api('POST', '/api/auth/register', ['email' => $email, 'password' => 'secret123', 'displayName' => 'Old Name']);
        $token = $this->login($email, 'secret123');
        $other = $this->login($email, 'secret123');

        self::assertSame('New Name', $this->api('PATCH', '/api/account', ['displayName' => 'New Name'], $token)['user']['displayName']);

        $error = $this->api('POST', '/api/account/password', ['currentPassword' => 'wrong', 'newPassword' => 'another123'], $token);
        self::assertArrayHasKey('currentPassword', $error['error']['details']['fields']);

        $this->api('POST', '/api/account/password', ['currentPassword' => 'secret123', 'newPassword' => 'another123'], $token);
        self::assertSame(200, $this->httpStatus());

        // This device stays signed in, other devices are signed out.
        $this->api('GET', '/api/auth/me', null, $token);
        self::assertSame(200, $this->httpStatus());
        $this->api('GET', '/api/auth/me', null, $other);
        self::assertSame(401, $this->httpStatus());

        $this->login($email, 'another123');
    }

    public function testLivePurchasesFeed(): void
    {
        $cursor = $this->api('GET', '/api/live/purchases')['cursor'];
        $buyer = $this->registerUser();
        $offer = $this->bestOffer('rust-pc-steam-key-global');
        $order = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => 1]]], $buyer)['order'];

        // A pending order is not shown yet.
        self::assertSame([], $this->api('GET', '/api/live/purchases?after='.$cursor)['items']);

        $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $buyer);
        $feed = $this->api('GET', '/api/live/purchases?after='.$cursor);
        self::assertSame('rust-pc-steam-key-global', $feed['items'][0]['productSlug']);
        self::assertArrayNotHasKey('email', $feed['items'][0]);
    }

    public function testProductEtag(): void
    {
        $this->client->request('GET', '/api/products/elden-ring-pc-steam-key-global');
        $etag = $this->client->getResponse()->headers->get('ETag');
        self::assertNotEmpty($etag);

        $this->client->request('GET', '/api/products/elden-ring-pc-steam-key-global', [], [], ['HTTP_IF_NONE_MATCH' => $etag]);
        self::assertSame(304, $this->httpStatus());
    }
}
