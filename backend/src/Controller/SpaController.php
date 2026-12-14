<?php

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * In production the React build is copied into public/. Real files (JS, CSS) are served
 * by the web server directly. Any other page URL (/store, /product/x, ...) gets index.html,
 * and React Router shows the right page.
 */
final class SpaController
{
    #[Route('/{path}', requirements: ['path' => '^(?!api/|media/).*'], methods: ['GET'], priority: -100)]
    public function __invoke(#[Autowire('%kernel.project_dir%')] string $projectDir): Response
    {
        $index = $projectDir.'/public/index.html';
        if (!is_file($index)) {
            return new Response('API is running. The frontend is not built into public/ (run it with Vite in development).', 200, ['Content-Type' => 'text/plain']);
        }

        return new Response((string) file_get_contents($index), 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }
}
