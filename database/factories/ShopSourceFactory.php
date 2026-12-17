<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Shop\ShopSource;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shop\ShopSource>
 */
class ShopSourceFactory extends Factory
{
    #[Override]
    protected $model = ShopSource::class;

    public function definition()
    {
        return [
            'source' => $this->faker->word(),
        ];
    }
}
