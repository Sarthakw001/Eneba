<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Service\Media\CoverArt;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Serves the generated SVG covers and banner pictures. Browsers cache them for a day. */
final class MediaController
{
    public function __construct(private readonly CoverArt $art)
    {
    }

    #[Route('/media/covers/{slug}.svg', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function cover(string $slug, ProductRepository $products): Response
    {
        $product = $products->findOneBy(['slug' => $slug]) ?? throw new NotFoundHttpException();

        return $this->svg($this->art->cover($slug, $product->getTitle(), str_replace('_', ' ', $product->getType()->value), $product->getPlatform()->getName()));
    }

    #[Route('/media/banners/{key}.svg', methods: ['GET'], requirements: ['key' => '[a-z0-9-]+'])]
    public function banner(string $key): Response
    {
        return $this->svg($this->art->banner($key, str_replace('-', ' ', $key)));
    }

    private function svg(string $svg): Response
    {
        $response = new Response($svg, 200, ['Content-Type' => 'image/svg+xml']);
        $response->setPublic();
        $response->setMaxAge(86400);

        return $response;
    }
}
