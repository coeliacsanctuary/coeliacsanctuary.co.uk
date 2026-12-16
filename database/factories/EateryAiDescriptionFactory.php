<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EateryAiDescription;
use App\Models\EatingOut\Eatery;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EateryAiDescription>
 */
class EateryAiDescriptionFactory extends Factory
{
    #[Override]
    protected $model = EateryAiDescription::class;

    public function definition(): array
    {
        return [
            'wheretoeat_id' => static::factoryForModel(Eatery::class),
            'description' => $this->faker->paragraph(),
        ];
    }
}
