<?php

namespace App\Controller\Api;

use App\Http\Revalidate;
use App\Service\Homepage\HomepageService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomepageController
{
    public function __construct(private readonly HomepageService $homepage)
    {
    }

    /**
     * Which blocks the homepage has, in order.
     * Admins can change blocks and banners at any time, so browsers check again on every visit (ETag, 304 when unchanged).
     */
    #[Route('/api/homepage', methods: ['GET'])]
    public function layout(Request $request): Response
    {
        return Revalidate::apply(new JsonResponse(['blocks' => $this->homepage->layout()]), $request);
    }

    /** Content of one block, filled by that block's own provider service. */
    #[Route('/api/homepage/blocks/{key}', methods: ['GET'], requirements: ['key' => '[a-z0-9_-]+'])]
    public function block(string $key, Request $request): Response
    {
        return Revalidate::apply(new JsonResponse($this->homepage->block($key)), $request);
    }
}
