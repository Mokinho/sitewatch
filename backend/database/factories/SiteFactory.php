<?php

namespace Database\Factories;

use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    protected $model = Site::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'url' => 'https://'.fake()->unique()->domainName(),
            'check_interval_minutes' => 5,
            'is_active' => true,
        ];
    }

    public function down(): static
    {
        return $this->state(fn () => ['status' => Site::STATUS_DOWN]);
    }

    public function up(): static
    {
        return $this->state(fn () => ['status' => Site::STATUS_UP]);
    }

    public function checkedMinutesAgo(int $minutes): static
    {
        return $this->state(fn () => ['last_checked_at' => now()->subMinutes($minutes)]);
    }
}
