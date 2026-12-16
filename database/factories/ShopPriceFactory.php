<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopPrice;
use Carbon\Carbon;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shop\ShopPrice>
 */
class ShopPriceFactory extends Factory
{
    #[Override]
    protected $model = ShopPrice::class;

    public function definition()
    {
        return [
            'purchasable_type' => ShopProduct::class,
            'purchasable_id' => self::factoryForModel(ShopProduct::class),
            'price' => $this->faker->numberBetween(100, 1500),
            'start_at' => Carbon::now()->subHour(),
            'sale_price' => false,
        ];
    }

    public function forProduct(ShopProduct $product): static
    {
        return $this->state(fn (): array => [
            'purchasable_type' => ShopProduct::class,
            'purchasable_id' => $product->id,
        ]);
    }

    public function onSale()
    {
        return $this->state(fn (): array => [
            'sale_price' => true,
        ]);
    }

    public function ended()
    {
        return $this->state(fn (): array => [
            'end_at' => Carbon::now()->subDay(),
        ]);
    }
}
