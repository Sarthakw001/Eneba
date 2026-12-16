<?php

namespace App\Service\Checkout;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\ProductKey;
use App\Entity\Refund;
use App\Entity\User;
use App\Enum\KeyStatus;
use App\Enum\OrderStatus;
use App\Http\ApiException;
use App\Repository\OfferRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductKeyRepository;
use App\Service\Payment\CardDetails;
use App\Service\Payment\PaymentGatewayInterface;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Checkout flow:
 *
 *   place()  cart -> pending order. The keys are RESERVED right away, so nobody else
 *            can buy them while the buyer is paying. Reservation lasts N minutes.
 *   pay()    charge the card. On success the reserved keys become SOLD and are shown to the buyer.
 *   expire / cancel  give reserved keys back to stock.
 *
 * Concurrency: rows are locked with SELECT ... FOR UPDATE inside transactions,
 * so two buyers can never get the same key and an order can never be paid twice.
 */
class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OfferRepository $offers,
        private readonly ProductKeyRepository $keys,
        private readonly OrderRepository $orders,
        private readonly PaymentGatewayInterface $gateway,
        private readonly OrderReferenceGenerator $references,
        private readonly int $reservationMinutes,
    ) {
    }

    /** @param array<int, int> $lines offerId => quantity */
    public function place(User $user, array $lines): Order
    {
        $this->releaseOverdueReservations();

        // Always lock offers in the same order (by id). This prevents deadlocks
        // between two checkouts that contain the same offers.
        ksort($lines);

        return $this->em->wrapInTransaction(function () use ($user, $lines): Order {
            $order = new Order(
                $this->references->next(),
                $user,
                new \DateTimeImmutable("+{$this->reservationMinutes} minutes"),
            );
            $problems = [];

            foreach ($lines as $offerId => $quantity) {
                $offer = $this->offers->findForUpdate($offerId);
                if (null === $offer || !$offer->isActive() || !$offer->getProduct()->isActive()) {
                    $problems[] = ['offerId' => $offerId, 'problem' => 'not_found', 'available' => 0];
                    continue;
                }

                $keys = $offer->getStock() >= $quantity ? $this->keys->lockAvailableKeys($offer, $quantity) : [];
                if (\count($keys) < $quantity) {
                    $problems[] = ['offerId' => $offerId, 'problem' => 'not_enough_stock', 'available' => $offer->getStock()];
                    continue;
                }

                $item = new OrderItem($order, $offer, $quantity);
                foreach ($keys as $key) {
                    $key->reserveFor($item);
                }
                $offer->decreaseStock($quantity);
                $order->addItem($item);
            }

            if ([] !== $problems) {
                // Throwing rolls back the whole transaction: no key stays reserved.
                throw new ApiException(409, 'cart_changed', 'Some items in your cart are no longer available. Please review your cart.', ['items' => $problems]);
            }

            $this->em->persist($order);

            return $order;
        });
    }

    public function pay(User $user, string $reference, CardDetails $card): Order
    {
        $order = $this->getForUser($user, $reference);

        if (OrderStatus::Paid === $order->getStatus()) {
            return $order; // paying twice (double click, retry) just returns the paid order
        }
        if (OrderStatus::Expired === $order->getStatus()) {
            throw new ApiException(409, 'reservation_expired', 'Your reservation has expired. Please check out again.');
        }
        if (!$order->isPending()) {
            throw new ApiException(409, 'order_closed', 'This order is no longer open for payment.');
        }

        $failure = null;
        $this->em->wrapInTransaction(function () use ($order, $card, &$failure): void {
            // Re-read the order and lock it. A second payment request for the
            // same order waits here and then sees that it is already paid.
            $this->em->refresh($order, LockMode::PESSIMISTIC_WRITE);

            if (OrderStatus::Paid === $order->getStatus()) {
                return;
            }
            if (!$order->isPending()) {
                $failure = new ApiException(409, 'order_closed', 'This order is no longer open for payment.');

                return;
            }

            // Note: with a real provider (e.g. Stripe) we would not call it while holding
            // a DB lock. We would create a PaymentIntent with an idempotency key and confirm
            // the order from a webhook. The simulated gateway answers instantly, so it is fine here.
            $result = $this->gateway->charge($order->getTotalCents(), $order->getCurrency(), $card, $order->getReference());

            if (!$result->success) {
                $order->markPaymentFailed((string) $result->message);
                $failure = new ApiException(402, 'payment_declined', (string) $result->message, ['declineCode' => $result->declineCode]);

                return; // commit, so the error message is saved on the order
            }

            $now = new \DateTimeImmutable();
            foreach ($order->getItems() as $item) {
                foreach ($item->getKeys() as $key) {
                    $key->markSold($now);
                }
            }
            $order->markPaid($now, (string) $result->reference, $card->brand(), $card->last4());
        });

        if (null !== $failure) {
            throw $failure;
        }

        return $order;
    }

    public function cancel(User $user, string $reference): Order
    {
        $order = $this->getForUser($user, $reference);
        if (!$order->isPending()) {
            throw new ApiException(409, 'order_closed', 'Only unpaid orders can be cancelled.');
        }
        $this->close($order, OrderStatus::Cancelled);

        return $order;
    }

    /** Loads an order of this user. Pending orders past their time are expired on the way. */
    public function getForUser(User $user, string $reference): Order
    {
        $order = $this->orders->findOneForUser($reference, $user) ?? throw ApiException::notFound('Order');

        if ($order->isReservationOver(new \DateTimeImmutable())) {
            $this->close($order, OrderStatus::Expired);
        }

        return $order;
    }

    public function revealKey(User $user, string $reference, int $keyId): ProductKey
    {
        $order = $this->getForUser($user, $reference);
        if (!\in_array($order->getStatus(), [OrderStatus::Paid, OrderStatus::Refunded], true)) {
            throw new ApiException(409, 'order_not_paid', 'Keys are available after payment.');
        }

        [, $key] = $this->findKey($order, $keyId);
        $key->reveal();
        $this->em->flush();

        return $key;
    }

    /** Keys can be refunded this many days after payment, if they were never revealed. */
    public const REFUND_DAYS = 30;

    public static function isRefundable(ProductKey $key, Order $order, ?\DateTimeImmutable $now = null): bool
    {
        $now ??= new \DateTimeImmutable();

        return OrderStatus::Paid === $order->getStatus()
            && KeyStatus::Sold === $key->getStatus()
            && null === $key->getRevealedAt()
            && null !== $order->getPaidAt()
            && $order->getPaidAt() > $now->modify('-'.self::REFUND_DAYS.' days');
    }

    /**
     * Instant refund of one key the buyer never revealed (like on Eneba).
     * The money goes back through the payment gateway and the key goes back on sale,
     * so the seller's stock goes up by one.
     */
    public function refundKey(User $user, string $reference, int $keyId): Order
    {
        $order = $this->getForUser($user, $reference);

        [$item, $key] = $this->findKey($order, $keyId);
        if (null !== $key->getRevealedAt()) {
            throw new ApiException(409, 'key_revealed', 'This key was already revealed, so it cannot be refunded.');
        }
        if (!self::isRefundable($key, $order)) {
            throw new ApiException(409, 'not_refundable', 'This key can no longer be refunded.');
        }

        $failure = null;
        $this->em->wrapInTransaction(function () use ($order, $item, $key, &$failure): void {
            // Same lock order as everywhere else: order first, then offer.
            $this->em->refresh($order, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($key);
            if (!self::isRefundable($key, $order)) {
                $failure = new ApiException(409, 'not_refundable', 'This key can no longer be refunded.');

                return;
            }
            $offer = $key->getOffer();
            $this->em->refresh($offer, LockMode::PESSIMISTIC_WRITE);

            $result = $this->gateway->refund((string) $order->getPaymentReference(), $item->getUnitPriceCents());
            if (!$result->success) {
                $failure = new ApiException(502, 'refund_failed', (string) $result->message);

                return;
            }

            $this->em->persist(new Refund($item, OrderPresenter::mask($key->getCode()), $item->getUnitPriceCents(), (string) $result->reference));
            $key->refundToStock();
            $item->removeKey($key);
            $offer->increaseStock(1);
            $order->addRefund($item->getUnitPriceCents());
        });

        if (null !== $failure) {
            throw $failure;
        }

        return $order;
    }

    /** @return array{0: OrderItem, 1: ProductKey} */
    private function findKey(Order $order, int $keyId): array
    {
        foreach ($order->getItems() as $item) {
            foreach ($item->getKeys() as $key) {
                if ($key->getId() === $keyId) {
                    return [$item, $key];
                }
            }
        }

        throw ApiException::notFound('Key');
    }

    /** Expires all pending orders whose time is over. Also run by the app:orders:expire command. */
    public function releaseOverdueReservations(): int
    {
        $count = 0;
        foreach ($this->orders->findOverduePendingIds(new \DateTimeImmutable()) as $id) {
            $order = $this->em->find(Order::class, $id);
            if (null !== $order && $this->close($order, OrderStatus::Expired)) {
                ++$count;
            }
        }

        return $count;
    }

    /** Puts the reserved keys back on sale and closes the order. */
    private function close(Order $order, OrderStatus $status): bool
    {
        return $this->em->wrapInTransaction(function () use ($order, $status): bool {
            $this->em->refresh($order, LockMode::PESSIMISTIC_WRITE);
            if (!$order->isPending()) {
                return false; // someone else paid or closed it in the meantime
            }

            foreach ($order->getItems() as $item) {
                $offer = $item->getOffer();
                $this->em->refresh($offer, LockMode::PESSIMISTIC_WRITE);
                $released = 0;
                foreach ($item->getKeys() as $key) {
                    if (KeyStatus::Reserved === $key->getStatus()) {
                        $key->release();
                        ++$released;
                    }
                }
                $offer->increaseStock($released);
            }
            $order->close($status);

            return true;
        });
    }
}
