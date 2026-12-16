<?php

namespace App\Enum;

enum OrderStatus: string
{
    // Order is created and keys are reserved, waiting for payment.
    case Pending = 'pending';
    // Payment went through and keys are delivered.
    case Paid = 'paid';
    // Reservation time ran out before payment. Keys went back to stock.
    case Expired = 'expired';
    // Buyer cancelled before paying. Keys went back to stock.
    case Cancelled = 'cancelled';
    // Every key of a paid order was refunded.
    case Refunded = 'refunded';
}
