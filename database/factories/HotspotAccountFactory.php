<?php

namespace Database\Factories;

use App\Models\HotspotAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HotspotAccount>
 */
class HotspotAccountFactory extends Factory
{
    protected $model = HotspotAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $profiles = ['default', 'siswa-tkj', 'lab-rpl', 'tamu-2jam'];
        $profile = fake()->randomElement($profiles);

        return [
            'username' => strtolower(fake()->unique()->bothify('bayang-##??')),
            'password' => fake()->bothify('nb-####??'),
            'profile' => $profile,
            'time_limit_minutes' => match ($profile) {
                'tamu-2jam' => 120,
                'siswa-tkj' => 480,
                'lab-rpl' => 720,
                default => 1440,
            },
            'data_limit_mb' => fake()->optional(0.4)->randomElement([512, 1024, 2048, 5120]),
            'expires_at' => now()->addDays(fake()->numberBetween(1, 14)),
            'is_active' => true,
            'used_uptime_seconds' => fake()->numberBetween(300, 3600),
            'comment' => fake()->optional(0.6)->sentence(4),
            'created_by' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subHours(4),
            'is_active' => true,
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }
}
