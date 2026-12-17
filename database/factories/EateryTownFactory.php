<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EatingOut\EateryTown;
use Illuminate\Support\Str;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EatingOut\EateryTown>
 */
class EateryTownFactory extends Factory
{
    #[Override]
    protected $model = EateryTown::class;

    public function definition()
    {
        $town = $this->faker->city();

        return [
            'county_id' => 1,
            'town' => $town,
            'slug' => Str::slug($town) . Str::random(5),
            'latlng' => '51,-1',
            'description' => null,
            'legacy' => Str::slug($town),
        ];
    }

    public function withoutLatLng(): self
    {
        return $this->state(['latlng' => null]);
    }
}
