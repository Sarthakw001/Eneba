<?php

namespace App\Tests\Functional;

use App\Command\SeedCommand;

final class AuthTest extends ApiTestCase
{
    public function testRegisterLoginMeLogout(): void
    {
        $email = 'new'.bin2hex(random_bytes(3)).'@test.dev';
        $data = $this->api('POST', '/api/auth/register', ['email' => $email, 'password' => 'secret123', 'displayName' => 'Neo']);
        self::assertSame(201, $this->httpStatus());
        self::assertSame($email, $data['user']['email']);

        $login = $this->api('POST', '/api/auth/login', ['email' => strtoupper($email), 'password' => 'secret123']);
        self::assertSame(200, $this->httpStatus());
        $token = $login['token'];

        $me = $this->api('GET', '/api/auth/me', null, $token);
        self::assertSame('Neo', $me['user']['displayName']);

        $this->api('POST', '/api/auth/logout', null, $token);
        $this->api('GET', '/api/auth/me', null, $token);
        self::assertSame(401, $this->httpStatus(), 'Token must stop working after logout');
    }

    public function testRegisterValidation(): void
    {
        $data = $this->api('POST', '/api/auth/register', ['email' => 'nope', 'password' => '123', 'displayName' => '']);
        self::assertSame(422, $this->httpStatus());
        self::assertArrayHasKey('email', $data['error']['details']['fields']);
        self::assertArrayHasKey('password', $data['error']['details']['fields']);
    }

    public function testDuplicateEmailAndWrongPassword(): void
    {
        $this->api('POST', '/api/auth/register', ['email' => SeedCommand::DEMO_EMAIL, 'password' => 'secret123', 'displayName' => 'Copy']);
        self::assertSame(409, $this->httpStatus());

        $data = $this->api('POST', '/api/auth/login', ['email' => SeedCommand::DEMO_EMAIL, 'password' => 'wrong-pass1']);
        self::assertSame(401, $this->httpStatus());
        self::assertSame('invalid_credentials', $data['error']['code']);
    }

    public function testProtectedRoutesNeedToken(): void
    {
        $data = $this->api('GET', '/api/orders');
        self::assertSame(401, $this->httpStatus());
        self::assertSame('auth_required', $data['error']['code']);

        $this->api('GET', '/api/orders', null, 'not-a-real-token');
        self::assertSame(401, $this->httpStatus());
    }
}
