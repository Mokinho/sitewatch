<?php

namespace Tests\Fakes;

use App\Services\Contracts\SslInspector;
use Carbon\CarbonImmutable;

class FakeSslInspector implements SslInspector
{
    public int $calls = 0;

    public function __construct(public ?CarbonImmutable $expiry = null) {}

    public function expiresAt(string $host, int $port = 443): ?CarbonImmutable
    {
        $this->calls++;

        return $this->expiry;
    }
}
