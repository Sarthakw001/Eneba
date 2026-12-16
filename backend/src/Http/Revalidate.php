<?php

namespace App\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For data that can change at any moment (stock, prices, admin edits to the homepage):
 * the browser must ask every time, but gets a tiny "304 Not Modified" when nothing changed.
 */
final class Revalidate
{
    public static function apply(Response $response, Request $request, bool $public = true): Response
    {
        $public ? $response->setPublic() : $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
