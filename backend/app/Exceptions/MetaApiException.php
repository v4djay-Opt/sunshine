<?php

namespace App\Exceptions;

use RuntimeException;

class MetaApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        public readonly int $httpStatus,
        public readonly array $context = [],
    ) {
        parent::__construct($message);
    }
}
