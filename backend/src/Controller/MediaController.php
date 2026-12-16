<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Service\Media\CoverArt;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Serves the generated SVG covers and banner pictures.
 *
 * Caching: the API links to "...svg?v=<CoverArt::VERSION>". Such a URL never changes its
 * picture, so browsers may keep it for a year. Old links without the current version
 * must be checked again every time (cheap: an ETag answer "304 Not Modified").
 */
final class MediaController
{
    public function __construct(private readonly CoverArt $art)
    {
    }

    #[Route('/media/covers/{slug}.svg', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function cover(string $slug, Request $request, ProductRepository $products): Response
    {
        $product = $products->findOneBy(['slug' => $slug]) ?? throw new NotFoundHttpException();

        return $this->svg($request, $this->art->cover($slug, $product->getTitle(), str_replace('_', ' ', $product->getType()->value), $product->getPlatform()->getName()));
    }

    #[Route('/media/banners/{key}.svg', methods: ['GET'], requirements: ['key' => '[a-z0-9-]+'])]
    public function banner(string $key, Request $request): Response
    {
        return $this->svg($request, $this->art->banner($key, str_replace('-', ' ', $key)));
    }

    private function svg(Request $request, string $svg): Response
    {
        $response = new Response($svg, 200, ['Content-Type' => 'image/svg+xml']);
        $response->setPublic();
        $response->setEtag(md5($svg));

        if (CoverArt::VERSION === $request->query->get('v')) {
            $response->setMaxAge(31536000);
            $response->setImmutable();
        } else {
            $response->setMaxAge(0);
            $response->headers->addCacheControlDirective('must-revalidate');
        }

        $response->isNotModified($request);

        return $response;
    }
}
