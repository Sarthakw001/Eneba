<?php

namespace App\Service\Payment;

/**
 * Fake payment provider. No real money moves.
 * It behaves like a provider in test mode: special test card numbers trigger errors,
 * every other valid card number is approved.
 *
 *   4242 4242 4242 4242   approved (Visa)
 *   5555 5555 5555 4444   approved (Mastercard)
 *   4000 0000 0000 0002   declined: card_declined
 *   4000 0000 0000 9995   declined: insufficient_funds
 *   4000 0000 0000 0119   declined: processing_error
 */
final class SimulatedPaymentGateway implements PaymentGatewayInterface
{
    public const DECLINES = [
        '4000000000000002' => ['card_declined', 'Your card was declined.'],
        '4000000000009995' => ['insufficient_funds', 'Your card has insufficient funds.'],
        '4000000000000119' => ['processing_error', 'The payment could not be processed. Please try again.'],
    ];

    /** @var array<string, PaymentResult> approved charges by idempotency key (per process) */
    private array $approved = [];

    public function charge(int $amountCents, string $currency, CardDetails $card, string $idempotencyKey): PaymentResult
    {
        if (isset($this->approved[$idempotencyKey])) {
            return $this->approved[$idempotencyKey];
        }

        if (isset(self::DECLINES[$card->number])) {
            [$code, $message] = self::DECLINES[$card->number];

            return PaymentResult::declined($code, $message);
        }

        if ($amountCents <= 0) {
            return PaymentResult::declined('invalid_amount', 'Nothing to pay.');
        }

        return $this->approved[$idempotencyKey] = PaymentResult::approved('sim_'.bin2hex(random_bytes(10)));
    }

    public function refund(string $paymentReference, int $amountCents): PaymentResult
    {
        if ($amountCents <= 0 || !str_starts_with($paymentReference, 'sim_')) {
            return PaymentResult::declined('refund_failed', 'The refund could not be processed.');
        }

        return PaymentResult::approved('sim_re_'.bin2hex(random_bytes(8)));
    }
}
