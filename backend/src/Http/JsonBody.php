<?php

namespace App\Http;

use Symfony\Component\HttpFoundation\Request;

/** Reads the JSON body of a request as an array, or fails with a 400 error. */
final class JsonBody
{
    public static function from(Request $request): array
    {
        $content = trim($request->getContent());
        if ('' === $content) {
            return [];
        }

        try {
            $data = json_decode($content, true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(400, 'invalid_json', 'The request body is not valid JSON.');
        }

        if (!\is_array($data)) {
            throw new ApiException(400, 'invalid_json', 'The request body must be a JSON object.');
        }

        return $data;
    }
}
