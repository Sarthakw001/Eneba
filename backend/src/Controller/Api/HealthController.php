<?php

namespace App\Controller\Api;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Health check for the hosting platform.
 *
 * GET /api/health          -> app is up (does not touch the database)
 * GET /api/health?deep=1   -> also checks the database
 *
 * The default check stays away from the database on purpose: hosting platforms call it
 * every few seconds, and that would keep a serverless database (which sleeps when idle)
 * awake all the time and use up its free hours.
 */
final class HealthController
{
    #[Route('/api/health', methods: ['GET'])]
    public function __invoke(Request $request, Connection $db): JsonResponse
    {
        if (!$request->query->getBoolean('deep')) {
            return new JsonResponse(['status' => 'ok']);
        }

        try {
            $db->fetchOne('SELECT 1');
            $database = 'ok';
        } catch (\Throwable) {
            $database = 'down';
        }

        return new JsonResponse(['status' => 'ok' === $database ? 'ok' : 'degraded', 'database' => $database], 'ok' === $database ? 200 : 503);
    }
}
