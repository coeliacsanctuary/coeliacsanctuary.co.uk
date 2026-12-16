<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Recipes\RecipeNutrition;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Recipes\RecipeNutrition>
 */
class RecipeNutritionFactory extends Factory
{
    #[Override]
    protected $model = RecipeNutrition::class;

    public function definition()
    {
        return [
            'calories' => $this->faker->randomDigitNotNull(),
            'carbs' => $this->faker->randomDigitNotNull(),
            'fat' => $this->faker->randomDigitNotNull(),
            'protein' => $this->faker->randomDigitNotNull(),
            'fibre' => $this->faker->randomDigitNotNull(),
            'sugar' => $this->faker->randomDigitNotNull(),
        ];
    }
}
