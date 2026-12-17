<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Announcement;
use Carbon\Carbon;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Announcement>
 */
class AnnouncementFactory extends Factory
{
    #[Override]
    protected $model = Announcement::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(),
            'text' => $this->faker->paragraph(),
            'live' => true,
            'expires_at' => Carbon::now()->addWeek(),
        ];
    }

    public function expired()
    {
        return $this->state(fn (): array => ['expires_at' => Carbon::now()->subWeek()]);
    }
}
