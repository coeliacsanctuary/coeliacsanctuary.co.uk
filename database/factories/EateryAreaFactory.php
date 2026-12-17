<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EatingOut\EateryArea;
use Illuminate\Support\Str;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EatingOut\EateryArea>
 */
class EateryAreaFactory extends Factory
{
    #[Override]
    protected $model = EateryArea::class;

    public function definition()
    {
        $area = $this->faker->city();

        return [
            'town_id' => 1,
            'area' => $area,
            'slug' => Str::slug($area),
            'latlng' => '51,-1',
        ];
    }

    public function withoutLatLng(): self
    {
        return $this->state(['latlng' => null]);
    }
}
