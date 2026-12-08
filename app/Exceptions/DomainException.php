<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Base exception for authoritative business rule violations with HTTP status mapping.
 */
class DomainException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'DOMAIN_ERROR',
        public readonly int $statusCode = 422,
        /** @var array<string, mixed> */
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }
}
