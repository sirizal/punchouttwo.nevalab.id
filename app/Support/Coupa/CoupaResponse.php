<?php

namespace App\Support\Coupa;

final class CoupaResponse
{
    public function __construct(
        public readonly int $status,
        public readonly string $body,
    ) {}

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
}
