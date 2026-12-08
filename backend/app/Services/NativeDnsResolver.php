<?php

namespace App\Services;

use App\Services\Contracts\DnsResolver;

/**
 * Looks up the A, AAAA, CNAME, MX and NS records for a host.
 */
class NativeDnsResolver implements DnsResolver
{
    public function records(string $host): array
    {
        $raw = @dns_get_record($host, DNS_A | DNS_AAAA | DNS_CNAME | DNS_MX | DNS_NS) ?: [];

        return array_values(array_map(fn (array $r) => [
            'type' => $r['type'],
            'value' => match ($r['type']) {
                'A' => $r['ip'],
                'AAAA' => $r['ipv6'],
                'MX' => $r['pri'].' '.$r['target'],
                default => $r['target'] ?? '',
            },
            'ttl' => $r['ttl'] ?? null,
        ], $raw));
    }
}
