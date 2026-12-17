<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EatingOut\EateryType;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EatingOut\EateryType>
 */
class EateryTypeFactory extends Factory
{
    #[Override]
    protected $model = EateryType::class;

    public function definition()
    {
        return [
            'type' => 'wte',
            'name' => 'Eatery',
        ];
    }
}
