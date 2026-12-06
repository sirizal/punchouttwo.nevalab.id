<?php

namespace App\Support\Cxml;

final class Credential
{
    public function __construct(
        public readonly string $domain,
        public readonly string $identity,
    ) {}

    public function matches(string $domain, string $identity): bool
    {
        return mb_strtolower($this->domain) === mb_strtolower($domain)
            && $this->identity === $identity;
    }
}
