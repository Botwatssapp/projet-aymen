<?php

declare(strict_types=1);

namespace App\Support\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Exception métier destinée à être rendue telle quelle au client API.
 */
class DomainException extends RuntimeException
{
    public function __construct(
        string $message,
        protected int $status = 422,
        protected ?string $errorCode = null,
        protected array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errorCode(): ?string
    {
        return $this->errorCode;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
