<?php

namespace App\Exceptions;

use RuntimeException;

final class CoupaAuthenticationException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 401)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }
}
