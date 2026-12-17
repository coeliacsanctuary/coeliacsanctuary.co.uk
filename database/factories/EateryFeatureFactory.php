<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EatingOut\EateryFeature;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EatingOut\EateryFeature>
 */
class EateryFeatureFactory extends Factory
{
    #[Override]
    protected $model = EateryFeature::class;

    public function definition()
    {
        return [
            'feature' => $this->faker->word(),
            'slug' => $this->faker->slug(),
        ];
    }
}
