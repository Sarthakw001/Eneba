<?php

namespace App\Http;

/**
 * Throw this from any service to stop the request with a clean JSON error.
 * ApiExceptionSubscriber turns it into a response.
 */
class ApiException extends \RuntimeException
{
    public function __construct(
        private readonly int $status,
        private readonly string $errorCode,
        string $message,
        private readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public static function notFound(string $what = 'Resource'): self
    {
        return new self(404, 'not_found', $what.' not found.');
    }

    public static function validation(array $fieldErrors): self
    {
        return new self(422, 'validation_failed', 'Please check the highlighted fields.', ['fields' => $fieldErrors]);
    }

    public function getStatus(): int { return $this->status; }
    public function getErrorCode(): string { return $this->errorCode; }
    public function getDetails(): array { return $this->details; }
}
