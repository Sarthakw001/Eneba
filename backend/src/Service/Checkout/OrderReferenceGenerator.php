<?php

namespace App\Service\Checkout;

use App\Repository\OrderRepository;

/** Creates order numbers like "EN-7K3QX9PD". Not guessable, unlike database ids. */
class OrderReferenceGenerator
{
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // no 0/O/1/I to avoid confusion

    public function __construct(private readonly OrderRepository $orders)
    {
    }

    public function next(): string
    {
        do {
            $ref = 'EN-';
            for ($i = 0; $i < 8; ++$i) {
                $ref .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
            }
        } while ($this->orders->referenceExists($ref));

        return $ref;
    }
}
