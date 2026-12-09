<?php

namespace Database\Seeders;

use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * A demo account with a few sites and a day of sample check history.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@sitewatch.test'],
            ['name' => 'Demo User', 'password' => 'password'],
        );
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

        $sites = [
            ['name' => 'Laravel', 'url' => 'https://laravel.com', 'base' => 180],
            ['name' => 'GitHub', 'url' => 'https://github.com', 'base' => 140],
            ['name' => 'Portfolio', 'url' => 'https://mokinho.github.io', 'base' => 95],
            ['name' => 'Example (always 404)', 'url' => 'https://example.com/missing-page', 'base' => 120],
        ];

        foreach ($sites as $data) {
            $site = $user->sites()->firstOrCreate(
                ['url' => $data['url']],
                ['name' => $data['name'], 'check_interval_minutes' => 5],
            );

            if ($site->checks()->exists()) {
                continue;
            }

            $failing = str_contains($data['url'], 'missing');

            // 24 hours of checks every 15 minutes.
            $rows = [];
            for ($i = 96; $i >= 1; $i--) {
                $rows[] = [
                    'status' => $failing ? Site::STATUS_DOWN : Site::STATUS_UP,
                    'http_status' => $failing ? 404 : 200,
                    'response_ms' => $data['base'] + random_int(-40, 120),
                    'checked_at' => now()->subMinutes($i * 15),
                ];
            }
            $site->checks()->createMany($rows);

            $site->forceFill([
                'status' => $failing ? Site::STATUS_DOWN : Site::STATUS_UP,
                'last_http_status' => $failing ? 404 : 200,
                'last_response_ms' => end($rows)['response_ms'],
                'last_checked_at' => now()->subMinutes(15),
            ])->save();

            if ($failing) {
                $site->incidents()->create(['reason' => 'HTTP 404', 'started_at' => now()->subDay()]);
            }
        }
    }
}
