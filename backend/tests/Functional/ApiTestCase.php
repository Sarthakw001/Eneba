<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    protected function api(string $method, string $uri, ?array $body = null, ?string $token = null): array
    {
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $token) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        $this->client->request($method, $uri, [], [], $headers, null !== $body ? json_encode($body) : null);

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    protected function httpStatus(): int
    {
        return $this->client->getResponse()->getStatusCode();
    }

    protected function registerUser(): string
    {
        $data = $this->api('POST', '/api/auth/register', [
            'email' => 'user'.bin2hex(random_bytes(4)).'@test.dev',
            'password' => 'secret123',
            'displayName' => 'Test Buyer',
        ]);
        self::assertSame(201, $this->httpStatus(), json_encode($data));

        return $data['token'];
    }

    protected function login(string $email, string $password): string
    {
        $data = $this->api('POST', '/api/auth/login', ['email' => $email, 'password' => $password]);
        self::assertSame(200, $this->httpStatus(), json_encode($data));

        return $data['token'];
    }

    /** Stock of one offer as the product page shows it (null = offer not listed). */
    protected function offerOnPage(string $slug, int $offerId): ?array
    {
        foreach ($this->api('GET', '/api/products/'.$slug)['offers'] ?? [] as $offer) {
            if ($offer['id'] === $offerId) {
                return $offer;
            }
        }

        return null;
    }

    /** Cheapest in-stock offer of a product. */
    protected function bestOffer(string $slug): array
    {
        $data = $this->api('GET', '/api/products/'.$slug);
        foreach ($data['offers'] as $offer) {
            if ($offer['id'] === $data['bestOfferId']) {
                return $offer;
            }
        }
        self::fail('No in-stock offer for '.$slug);
    }

    protected static function card(string $number = '4242424242424242'): array
    {
        return ['cardNumber' => $number, 'expMonth' => 12, 'expYear' => (int) date('Y') + 2, 'cvc' => '123', 'holder' => 'Test Buyer'];
    }
}
