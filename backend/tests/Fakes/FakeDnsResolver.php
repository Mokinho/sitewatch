<?php

namespace Tests\Fakes;

use App\Services\Contracts\DnsResolver;

class FakeDnsResolver implements DnsResolver
{
    public function records(string $host): array
    {
        return [['type' => 'A', 'value' => '203.0.113.10', 'ttl' => 300]];
    }
}
