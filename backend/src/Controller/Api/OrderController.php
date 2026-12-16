<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Http\JsonBody;
use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Repository\RefundRepository;
use App\Service\Checkout\CartLines;
use App\Service\Checkout\OrderPresenter;
use App\Service\Checkout\OrderService;
use App\Service\Payment\CardDetails;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Checkout and order history. Everything here needs a signed-in user (see security.yaml). */
#[Route('/api/orders', requirements: ['reference' => 'EN-[A-Z0-9]{8}'])]
final class OrderController
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly RefundRepository $refunds,
    ) {
    }

    /** Step 1 of checkout: create the order and reserve the keys. */
    #[Route('', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $lines = CartLines::fromRequestData(JsonBody::from($request)['items'] ?? null);

        return new JsonResponse(['order' => $this->present($this->orders->place($user, $lines))], 201);
    }

    /** Step 2: pay. On success the response contains the keys. */
    #[Route('/{reference}/pay', methods: ['POST'])]
    public function pay(string $reference, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $card = CardDetails::fromArray(JsonBody::from($request));

        return new JsonResponse(['order' => $this->present($this->orders->pay($user, $reference, $card))]);
    }

    #[Route('/{reference}/cancel', methods: ['POST'])]
    public function cancel(string $reference, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['order' => $this->present($this->orders->cancel($user, $reference))]);
    }

    #[Route('', methods: ['GET'])]
    public function history(#[CurrentUser] User $user, OrderRepository $repository): JsonResponse
    {
        $this->orders->releaseOverdueReservations();

        return new JsonResponse(['orders' => array_map(OrderPresenter::summary(...), $repository->findForUser($user))]);
    }

    #[Route('/{reference}', methods: ['GET'])]
    public function show(string $reference, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['order' => $this->present($this->orders->getForUser($user, $reference))]);
    }

    /** Instant refund of a key that was never revealed. The key goes back on sale. */
    #[Route('/{reference}/keys/{keyId}/refund', methods: ['POST'], requirements: ['keyId' => '\d+'])]
    public function refundKey(string $reference, int $keyId, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['order' => $this->present($this->orders->refundKey($user, $reference, $keyId))]);
    }

    private function present(Order $order): array
    {
        return OrderPresenter::full($order, $this->refunds->findForOrder($order));
    }

    /** Shows one key. We remember when a key was first seen (refunds are only for unseen keys). */
    #[Route('/{reference}/keys/{keyId}/reveal', methods: ['POST'], requirements: ['keyId' => '\d+'])]
    public function revealKey(string $reference, int $keyId, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['key' => OrderPresenter::key($this->orders->revealKey($user, $reference, $keyId))]);
    }
}
