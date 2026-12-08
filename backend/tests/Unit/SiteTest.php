<?php

namespace Tests\Unit;

use App\Models\Site;
use PHPUnit\Framework\TestCase;

class SiteTest extends TestCase
{
    public function test_it_reads_the_host_and_scheme_from_the_url(): void
    {
        $site = new Site(['url' => 'https://shop.example.com/path']);

        $this->assertSame('shop.example.com', $site->host());
        $this->assertTrue($site->usesHttps());
        $this->assertFalse((new Site(['url' => 'http://example.com']))->usesHttps());
    }
}
