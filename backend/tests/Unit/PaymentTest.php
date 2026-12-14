<?php

namespace App\Tests\Unit;

use App\Http\ApiException;
use App\Service\Payment\CardDetails;
use App\Service\Payment\SimulatedPaymentGateway;
use PHPUnit\Framework\TestCase;

final class PaymentTest extends TestCase
{
    private function card(string $number, array $extra = []): CardDetails
    {
        return CardDetails::fromArray($extra + ['cardNumber' => $number, 'expMonth' => 12, 'expYear' => 2099, 'cvc' => '123', 'holder' => 'Test Buyer']);
    }

    public function testLuhn(): void
    {
        self::assertTrue(CardDetails::luhn('4242424242424242'));
        self::assertFalse(CardDetails::luhn('4242424242424241'));
    }

    public function testCardIsParsed(): void
    {
        $card = $this->card('4242 4242 4242 4242');
        self::assertSame('visa', $card->brand());
        self::assertSame('4242', $card->last4());
        self::assertSame('mastercard', $this->card('5555555555554444')->brand());
    }

    public function testInvalidCardGivesFieldErrors(): void
    {
        try {
            CardDetails::fromArray(['cardNumber' => '1234', 'expMonth' => 1, 'expYear' => 2001, 'cvc' => 'x', 'holder' => ''], new \DateTimeImmutable('2026-12-01'));
            self::fail('Expected a validation error');
        } catch (ApiException $e) {
            self::assertSame(422, $e->getStatus());
            self::assertSame(['cardNumber', 'expiry', 'cvc', 'holder'], array_keys($e->getDetails()['fields']));
        }
    }

    public function testGatewayApprovesAndDeclines(): void
    {
        $gateway = new SimulatedPaymentGateway();

        $ok = $gateway->charge(1000, 'EUR', $this->card('4242424242424242'), 'EN-AAAA');
        self::assertTrue($ok->success);
        self::assertStringStartsWith('sim_', (string) $ok->reference);

        $declined = $gateway->charge(1000, 'EUR', $this->card('4000000000000002'), 'EN-BBBB');
        self::assertFalse($declined->success);
        self::assertSame('card_declined', $declined->declineCode);

        $poor = $gateway->charge(1000, 'EUR', $this->card('4000000000009995'), 'EN-CCCC');
        self::assertSame('insufficient_funds', $poor->declineCode);
    }

    public function testSameIdempotencyKeyIsChargedOnce(): void
    {
        $gateway = new SimulatedPaymentGateway();
        $first = $gateway->charge(1000, 'EUR', $this->card('4242424242424242'), 'EN-SAME');
        $second = $gateway->charge(1000, 'EUR', $this->card('4242424242424242'), 'EN-SAME');
        self::assertSame($first->reference, $second->reference);
    }
}
