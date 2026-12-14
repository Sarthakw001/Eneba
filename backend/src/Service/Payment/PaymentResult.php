<?php

namespace App\Service\Payment;

final class PaymentResult
{
    private function __construct(
        public readonly bool $success,
        public readonly ?string $reference,
        public readonly ?string $declineCode,
        public readonly ?string $message,
    ) {
    }

    public static function approved(string $reference): self
    {
        return new self(true, $reference, null, null);
    }

    public static function declined(string $code, string $message): self
    {
        return new self(false, null, $code, $message);
    }
}
