<?php

namespace App\Controller\Api;

use App\Http\JsonBody;
use App\Service\Checkout\CartLines;
use App\Service\Checkout\CartQuoteService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CartController
{
    /**
     * The browser sends what is in the cart; we answer with today's prices and stock.
     * Public: guests can fill a cart, sign-in is only needed at checkout.
     */
    #[Route('/api/cart/quote', methods: ['POST'])]
    public function quote(Request $request, CartQuoteService $quotes): JsonResponse
    {
        $data = JsonBody::from($request);
        if ([] === ($data['items'] ?? [])) {
            return new JsonResponse(['items' => [], 'totalCents' => 0, 'currency' => 'EUR']);
        }

        return new JsonResponse($quotes->quote(CartLines::fromRequestData($data['items'])));
    }
}
