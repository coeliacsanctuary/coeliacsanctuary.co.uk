<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Shop\ShopCustomsFee;
use App\Models\Shop\ShopPostageCountry;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shop\ShopCustomsFee>
 */
class ShopCustomsFeeFactory extends Factory
{
    #[Override]
    protected $model = ShopCustomsFee::class;

    public function definition()
    {
        return [
            'postage_country_id' => self::factoryForModel(ShopPostageCountry::class),
            'fee' => $this->faker->numberBetween(100, 200),
            'description' => $this->faker->sentence(),
        ];
    }
}
