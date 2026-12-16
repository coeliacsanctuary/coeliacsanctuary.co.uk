<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Recipes\RecipeMeal;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Recipes\RecipeMeal>
 */
class RecipeMealFactory extends Factory
{
    #[Override]
    protected $model = RecipeMeal::class;

    public function definition()
    {
        return [
            'meal' => $this->faker->word(),
            'slug' => $this->faker->slug(),
        ];
    }
}
