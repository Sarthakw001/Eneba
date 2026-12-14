<?php

namespace App\Controller\Api;

use App\Service\Homepage\HomepageService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HomepageController
{
    public function __construct(private readonly HomepageService $homepage)
    {
    }

    /** Which blocks the homepage has, in order. */
    #[Route('/api/homepage', methods: ['GET'])]
    public function layout(): JsonResponse
    {
        return (new JsonResponse(['blocks' => $this->homepage->layout()]))->setPublic()->setMaxAge(30);
    }

    /** Content of one block, filled by that block's own provider service. */
    #[Route('/api/homepage/blocks/{key}', methods: ['GET'], requirements: ['key' => '[a-z0-9_-]+'])]
    public function block(string $key): JsonResponse
    {
        return (new JsonResponse($this->homepage->block($key)))->setPublic()->setMaxAge(30);
    }
}
