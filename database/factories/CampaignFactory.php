<?php

namespace Database\Factories;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Campaign '.fake()->unique()->numerify('###'),
            'code' => 'cmp-'.fake()->unique()->numerify('#####'),
            'platform' => fake()->randomElement(['Meta Ads', 'Google Ads', 'TikTok Ads', 'LinkedIn Ads']),
            'daily_budget' => 100,
            'status' => 'active',
            'notify_email' => null,
        ];
    }

    public function paused(): static
    {
        return $this->state(['status' => 'paused']);
    }
}
