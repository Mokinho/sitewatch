<?php

namespace App\Services\Contracts;

use Carbon\CarbonImmutable;

interface SslInspector
{
    /**
     * When the certificate served for the host expires, or null if it can't be read.
     */
    public function expiresAt(string $host, int $port = 443): ?CarbonImmutable;
}
