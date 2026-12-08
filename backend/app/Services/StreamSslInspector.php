<?php

namespace App\Services;

use App\Services\Contracts\SslInspector;
use Carbon\CarbonImmutable;

/**
 * Reads the TLS certificate a host serves, using PHP's stream sockets.
 */
class StreamSslInspector implements SslInspector
{
    public function expiresAt(string $host, int $port = 443): ?CarbonImmutable
    {
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => false,
            'verify_peer_name' => false,
            'SNI_enabled' => true,
            'peer_name' => $host,
        ]]);

        $client = @stream_socket_client(
            "ssl://{$host}:{$port}",
            $errno,
            $errstr,
            (float) config('sitewatch.http_timeout'),
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if ($client === false) {
            return null;
        }

        $params = stream_context_get_params($client);
        fclose($client);

        $cert = $params['options']['ssl']['peer_certificate'] ?? null;
        $info = $cert ? openssl_x509_parse($cert) : false;

        return isset($info['validTo_time_t'])
            ? CarbonImmutable::createFromTimestamp($info['validTo_time_t'])
            : null;
    }
}
