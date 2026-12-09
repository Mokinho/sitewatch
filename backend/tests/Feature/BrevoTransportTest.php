<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BrevoTransportTest extends TestCase
{
    public function test_mail_is_sent_through_the_brevo_api(): void
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'abc'], 201)]);
        config([
            'mail.default' => 'brevo',
            'services.brevo.key' => 'test-key',
            'mail.from' => ['address' => 'alerts@example.com', 'name' => 'SiteWatch'],
        ]);

        Mail::raw('Your site is down.', fn ($m) => $m->to('owner@example.com')->subject('Down'));

        Http::assertSent(fn ($request) => $request->url() === 'https://api.brevo.com/v3/smtp/email'
            && $request->hasHeader('api-key', 'test-key')
            && $request['sender']['email'] === 'alerts@example.com'
            && $request['to'][0]['email'] === 'owner@example.com'
            && $request['subject'] === 'Down');
    }
}
