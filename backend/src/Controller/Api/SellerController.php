<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Http\ApiException;
use App\Http\JsonBody;
use App\Service\Account\UserPresenter;
use App\Service\Seller\KeyCodeParser;
use App\Service\Seller\SellerService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Seller dashboard API. Needs a signed-in user; everything except "open shop" also needs a seller shop. */
#[Route('/api/seller', requirements: ['id' => '\d+'])]
final class SellerController
{
    public function __construct(private readonly SellerService $sellers)
    {
    }

    /** Any user can open a seller shop. */
    #[Route('/shop', methods: ['POST'])]
    public function openShop(Request $request, #[CurrentUser] User $user, UserPresenter $users): JsonResponse
    {
        $seller = $this->sellers->openShop($user, (string) (JsonBody::from($request)['name'] ?? ''));

        return new JsonResponse(['seller' => SellerService::presentSeller($seller), 'user' => $users->present($user)], 201);
    }

    /** Everything the dashboard shows on one call: shop, stats, offers, latest sales. */
    #[Route('/dashboard', methods: ['GET'])]
    public function dashboard(#[CurrentUser] User $user): JsonResponse
    {
        $seller = $this->sellers->requireSeller($user);

        return new JsonResponse([
            'seller' => SellerService::presentSeller($seller),
            'stats' => $this->sellers->stats($seller),
            'offers' => $this->sellers->offers($seller),
            'sales' => $this->sellers->sales($seller),
        ]);
    }

    /** List a product: {"productId": 12, "priceCents": 1999, "keys": "AAAA-BBBB\nCCCC-DDDD"} */
    #[Route('/offers', methods: ['POST'])]
    public function createOffer(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $seller = $this->sellers->requireSeller($user);
        $data = JsonBody::from($request);
        $parsed = $this->parseKeys($data['keys'] ?? '', required: false);

        $offer = $this->sellers->createOffer($seller, (int) ($data['productId'] ?? 0), (int) ($data['priceCents'] ?? 0), $parsed['codes']);

        return new JsonResponse(['offerId' => $offer->getId(), 'added' => $offer->getStock(), 'invalid' => $parsed['invalid']], 201);
    }

    /** Upload more keys: stock goes up by the number of new keys. */
    #[Route('/offers/{id}/keys', methods: ['POST'])]
    public function addKeys(int $id, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $seller = $this->sellers->requireSeller($user);
        $parsed = $this->parseKeys(JsonBody::from($request)['keys'] ?? '', required: true);
        $result = $this->sellers->addKeys($seller, $id, $parsed['codes']);

        return new JsonResponse($result + ['invalid' => $parsed['invalid'], 'duplicatesInUpload' => $parsed['duplicates']]);
    }

    /** Change price and/or pause: {"priceCents": 1899} or {"active": false} */
    #[Route('/offers/{id}', methods: ['PATCH'])]
    public function updateOffer(int $id, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $seller = $this->sellers->requireSeller($user);
        $data = JsonBody::from($request);
        $offer = $this->sellers->updateOffer(
            $seller,
            $id,
            \array_key_exists('priceCents', $data) ? (int) $data['priceCents'] : null,
            \array_key_exists('active', $data) ? (bool) $data['active'] : null,
        );

        return new JsonResponse(['id' => $offer->getId(), 'priceCents' => $offer->getPriceCents(), 'active' => $offer->isActive(), 'stock' => $offer->getStock()]);
    }

    /** @return array{codes: list<string>, invalid: list<string>, duplicates: int} */
    private function parseKeys(mixed $input, bool $required): array
    {
        $parsed = KeyCodeParser::parse(\is_array($input) ? array_map('strval', $input) : (string) $input);
        if ([] !== $parsed['invalid'] && [] === $parsed['codes']) {
            throw ApiException::validation(['keys' => 'None of the keys look valid. Use letters, numbers and dashes (5 to 64 characters), one key per line.']);
        }
        if ($required && [] === $parsed['codes']) {
            throw ApiException::validation(['keys' => 'Paste at least one key.']);
        }

        return $parsed;
    }
}
