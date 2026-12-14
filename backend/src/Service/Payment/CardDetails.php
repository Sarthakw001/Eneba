<?php

namespace App\Service\Payment;

use App\Http\ApiException;

/**
 * Card data from the payment form. It lives only in memory during the request:
 * we never save the full number or CVC, only brand + last 4 digits.
 */
final class CardDetails
{
    private function __construct(
        public readonly string $number,
        public readonly int $expMonth,
        public readonly int $expYear,
        #[\SensitiveParameter] public readonly string $cvc,
        public readonly string $holder,
    ) {
    }

    /** Validates the form input. Throws a 422 error with field messages when something is wrong. */
    public static function fromArray(array $data, ?\DateTimeImmutable $now = null): self
    {
        $now ??= new \DateTimeImmutable();
        $errors = [];

        $number = preg_replace('/[\s-]+/', '', (string) ($data['cardNumber'] ?? ''));
        if (!preg_match('/^\d{12,19}$/', $number) || !self::luhn($number)) {
            $errors['cardNumber'] = 'Card number is not valid.';
        }

        $month = (int) ($data['expMonth'] ?? 0);
        $year = (int) ($data['expYear'] ?? 0);
        if ($year > 0 && $year < 100) {
            $year += 2000;
        }
        if ($month < 1 || $month > 12 || $year < 2000) {
            $errors['expiry'] = 'Expiry date is not valid.';
        } elseif ($year < (int) $now->format('Y') || ($year === (int) $now->format('Y') && $month < (int) $now->format('n'))) {
            $errors['expiry'] = 'This card has expired.';
        }

        $cvc = (string) ($data['cvc'] ?? '');
        $cvcLength = self::detectBrand($number) === 'amex' ? 4 : 3;
        if (!preg_match('/^\d{'.$cvcLength.'}$/', $cvc)) {
            $errors['cvc'] = "CVC must be {$cvcLength} digits.";
        }

        $holder = trim((string) ($data['holder'] ?? ''));
        if (mb_strlen($holder) < 2 || mb_strlen($holder) > 60) {
            $errors['holder'] = 'Please enter the name on the card.';
        }

        if ([] !== $errors) {
            throw ApiException::validation($errors);
        }

        return new self($number, $month, $year, $cvc, $holder);
    }

    public function brand(): string
    {
        return self::detectBrand($this->number);
    }

    public function last4(): string
    {
        return substr($this->number, -4);
    }

    /** Luhn checksum: catches most typos in card numbers. */
    public static function luhn(string $number): bool
    {
        $sum = 0;
        $double = false;
        for ($i = \strlen($number) - 1; $i >= 0; --$i) {
            $digit = (int) $number[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $double = !$double;
        }

        return 0 === $sum % 10;
    }

    private static function detectBrand(string $number): string
    {
        return match (true) {
            str_starts_with($number, '4') => 'visa',
            (bool) preg_match('/^(5[1-5]|2[2-7])/', $number) => 'mastercard',
            (bool) preg_match('/^3[47]/', $number) => 'amex',
            default => 'card',
        };
    }
}
