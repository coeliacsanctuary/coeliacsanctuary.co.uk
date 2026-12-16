<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GoogleGeocodeCache;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GoogleGeocodeCache>
 */
class GoogleGeocodeCacheFactory extends Factory
{
    #[Override]
    protected $model = GoogleGeocodeCache::class;

    public function definition(): array
    {
        return [
            'term' => $this->faker->word(),
            'response' => '{"lat":51,"lng":-1}',
            'hits' => 1,
            'most_recent_hit' => now(),
        ];
    }
}
