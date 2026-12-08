<?php

namespace Tests;

use App\Services\Contracts\DnsResolver;
use App\Services\Contracts\SslInspector;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Fakes\FakeDnsResolver;
use Tests\Fakes\FakeSslInspector;

abstract class TestCase extends BaseTestCase
{
    protected FakeSslInspector $ssl;

    protected function setUp(): void
    {
        parent::setUp();

        // Never open real sockets or DNS lookups in tests.
        $this->ssl = new FakeSslInspector(now()->toImmutable()->addDays(60));
        $this->app->instance(SslInspector::class, $this->ssl);
        $this->app->instance(DnsResolver::class, new FakeDnsResolver);
    }
}
