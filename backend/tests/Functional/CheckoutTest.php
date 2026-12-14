<?php

namespace App\Tests\Functional;

final class CheckoutTest extends ApiTestCase
{
    public function testFullPurchaseDeliversKeys(): void
    {
        $token = $this->registerUser();
        $offer = $this->bestOffer('hades-pc-steam-key-global');

        $quote = $this->api('POST', '/api/cart/quote', ['items' => [['offerId' => $offer['id'], 'quantity' => 2]]]);
        self::assertSame($offer['priceCents'] * 2, $quote['totalCents']);

        $created = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => 2]]], $token);
        self::assertSame(201, $this->httpStatus(), json_encode($created));
        $order = $created['order'];
        self::assertSame('pending', $order['status']);
        self::assertSame($offer['priceCents'] * 2, $order['totalCents']);
        self::assertGreaterThan(0, $order['secondsLeft']);

        // Keys are reserved: stock went down by 2.
        self::assertSame($offer['stock'] - 2, $this->bestOfferStock('hades-pc-steam-key-global', $offer['id']));

        $paid = $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $token)['order'];
        self::assertSame('paid', $paid['status']);
        self::assertSame('4242', $paid['payment']['last4']);
        self::assertCount(2, $paid['items'][0]['keys']);
        self::assertNull($paid['items'][0]['keys'][0]['code'], 'Key stays hidden until revealed');

        $key = $this->api('POST', '/api/orders/'.$order['reference'].'/keys/'.$paid['items'][0]['keys'][0]['id'].'/reveal', null, $token)['key'];
        self::assertMatchesRegularExpression('/^[A-Z0-9]{5}-[A-Z0-9]{5}-[A-Z0-9]{5}$/', $key['code']);

        // Paying again does not charge twice.
        $again = $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $token)['order'];
        self::assertSame($paid['payment']['reference'], $again['payment']['reference']);

        $history = $this->api('GET', '/api/orders', null, $token);
        self::assertSame($order['reference'], $history['orders'][0]['reference']);
    }

    public function testDeclinedCardKeepsOrderOpen(): void
    {
        $token = $this->registerUser();
        $offer = $this->bestOffer('stardew-valley-pc-steam-key-global');
        $order = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => 1]]], $token)['order'];

        $error = $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card('4000000000000002'), $token);
        self::assertSame(402, $this->httpStatus());
        self::assertSame('card_declined', $error['error']['details']['declineCode']);

        $again = $this->api('GET', '/api/orders/'.$order['reference'], null, $token)['order'];
        self::assertSame('pending', $again['status']);
        self::assertSame('Your card was declined.', $again['lastPaymentError']);

        $paid = $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $token)['order'];
        self::assertSame('paid', $paid['status']);
    }

    public function testCancelPutsKeysBack(): void
    {
        $token = $this->registerUser();
        $offer = $this->bestOffer('terraria-pc-steam-key-global');
        $order = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => 1]]], $token)['order'];
        self::assertSame($offer['stock'] - 1, $this->bestOfferStock('terraria-pc-steam-key-global', $offer['id']));

        $cancelled = $this->api('POST', '/api/orders/'.$order['reference'].'/cancel', null, $token)['order'];
        self::assertSame('cancelled', $cancelled['status']);
        self::assertSame($offer['stock'], $this->bestOfferStock('terraria-pc-steam-key-global', $offer['id']));
    }

    public function testCannotBuyMoreThanStock(): void
    {
        $token = $this->registerUser();
        // Find an offer with fewer than 10 keys (10 is the max quantity per line).
        $offer = null;
        foreach (['valheim-pc-steam-key-global', 'rust-pc-steam-key-global', 'tekken-8-pc-steam-key-global', 'lies-of-p-pc-steam-key-global', 'phasmophobia-pc-steam-key-global'] as $slug) {
            foreach ($this->api('GET', '/api/products/'.$slug)['offers'] as $candidate) {
                if ($candidate['stock'] > 0 && $candidate['stock'] < 10) {
                    $offer = $candidate;
                    break 2;
                }
            }
        }
        self::assertNotNull($offer, 'Demo data should contain an offer with a few keys left');

        $data = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => $offer['stock'] + 1]]], $token);
        self::assertSame(409, $this->httpStatus());
        self::assertSame('cart_changed', $data['error']['code']);
        self::assertSame($offer['stock'], $data['error']['details']['items'][0]['available']);
    }

    public function testOrdersArePrivate(): void
    {
        $alice = $this->registerUser();
        $bob = $this->registerUser();
        $offer = $this->bestOffer('terraria-pc-steam-key-global');
        $order = $this->api('POST', '/api/orders', ['items' => [['offerId' => $offer['id'], 'quantity' => 1]]], $alice)['order'];

        $this->api('GET', '/api/orders/'.$order['reference'], null, $bob);
        self::assertSame(404, $this->httpStatus());
        $this->api('POST', '/api/orders/'.$order['reference'].'/pay', self::card(), $bob);
        self::assertSame(404, $this->httpStatus());
    }

    private function bestOfferStock(string $slug, int $offerId): int
    {
        foreach ($this->api('GET', '/api/products/'.$slug)['offers'] as $offer) {
            if ($offer['id'] === $offerId) {
                return $offer['stock'];
            }
        }

        return 0;
    }
}
