<?php

namespace App\EventSubscriber;

use App\Http\ApiError;
use App\Http\ApiException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/** Turns any exception on an /api route into the standard JSON error shape. */
final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => [
            // Our own expected errors (validation, out of stock, ...) are answered first,
            // so Symfony does not log them as crashes.
            ['onApiException', 10],
            // Everything else runs after the security listener (priority 1), so 401/403 still work.
            ['onOtherException', -10],
        ]];
    }

    public function onApiException(ExceptionEvent $event): void
    {
        $e = $event->getThrowable();
        if ($e instanceof ApiException && str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            $event->setResponse(ApiError::response($e->getStatus(), $e->getErrorCode(), $e->getMessage(), $e->getDetails()));
        }
    }

    public function onOtherException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $e = $event->getThrowable();

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $code = match ($status) {
                400 => 'bad_request',
                401 => 'auth_required',
                403 => 'forbidden',
                404 => 'not_found',
                405 => 'method_not_allowed',
                429 => 'too_many_requests',
                default => 'http_error',
            };
            $message = match ($status) {
                404 => 'Not found.',
                403 => 'You do not have access to this.',
                default => $e->getMessage() ?: 'Request failed.',
            };
            $event->setResponse(ApiError::response($status, $code, $message));

            return;
        }

        $this->logger->error('Unhandled API error: '.$e->getMessage(), ['exception' => $e]);
        $event->setResponse(ApiError::response(500, 'server_error', 'Something went wrong on our side. Please try again.'));
    }
}
