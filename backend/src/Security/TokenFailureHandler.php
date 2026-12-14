<?php

namespace App\Security;

use App\Http\ApiError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

/** Answer for a token that is wrong or expired. The frontend then signs the user out. */
final class TokenFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return ApiError::response(401, 'invalid_token', 'Your session has expired. Please sign in again.');
    }
}
