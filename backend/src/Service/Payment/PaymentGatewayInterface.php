<?php

namespace App\Service\Payment;

/**
 * The checkout only talks to this interface. Today it is a simulated gateway;
 * a Stripe (test mode) gateway can be added later without changing the checkout code.
 */
interface PaymentGatewayInterface
{
    /**
     * @param string $idempotencyKey the same key must never charge twice (we use the order reference)
     */
    public function charge(int $amountCents, string $currency, CardDetails $card, string $idempotencyKey): PaymentResult;

    /** Gives money back for (part of) an earlier charge. */
    public function refund(string $paymentReference, int $amountCents): PaymentResult;
}
