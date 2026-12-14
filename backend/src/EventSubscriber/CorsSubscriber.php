<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Small CORS support for the API. Only needed when the React app runs on a different
 * domain than the API (for example Vercel + Render). Allowed origins come from
 * the CORS_ALLOW_ORIGIN env variable (a regex).
 */
final class CorsSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly string $allowedOriginPattern)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Run before routing and security so preflight requests are answered right away.
            KernelEvents::REQUEST => ['onRequest', 250],
            KernelEvents::RESPONSE => ['onResponse', 0],
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || 'OPTIONS' !== $request->getMethod() || !$this->isApi($request->getPathInfo())) {
            return;
        }

        $response = new Response('', 204);
        $this->addHeaders($request->headers->get('Origin'), $response);
        $event->setResponse($response);
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->isApi($event->getRequest()->getPathInfo())) {
            return;
        }
        $this->addHeaders($event->getRequest()->headers->get('Origin'), $event->getResponse());
    }

    private function addHeaders(?string $origin, Response $response): void
    {
        if (null === $origin || '' === $this->allowedOriginPattern || !preg_match('{'.$this->allowedOriginPattern.'}', $origin)) {
            return;
        }
        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        $response->headers->set('Access-Control-Max-Age', '3600');
        $response->setVary(array_merge($response->getVary(), ['Origin']));
    }

    private function isApi(string $path): bool
    {
        return str_starts_with($path, '/api');
    }
}
