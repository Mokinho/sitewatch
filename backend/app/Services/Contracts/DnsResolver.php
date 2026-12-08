<?php

namespace App\Services\Contracts;

interface DnsResolver
{
    /**
     * @return list<array{type: string, value: string, ttl: int|null}>
     */
    public function records(string $host): array;
}
