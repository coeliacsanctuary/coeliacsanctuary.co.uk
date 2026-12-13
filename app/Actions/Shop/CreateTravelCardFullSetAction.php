<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreateTravelCardFullSetAction
{
    public function handle(int $quantity): void
    {
        /** @var ShopProduct $fullSet */
        $fullSet = ShopProduct::query()->findOrFail(22);

        $cardsToUpdate = ShopProduct::query()
            ->whereRelation('categories', 'id', 1)
            ->whereNot('id', 22)
            ->with(['variants'])
            ->get();

        $cardsToUpdate->each(function (ShopProduct $card) use ($quantity): void {
            if ($card->variants->first()?->quantity < $quantity) {
                $suffix = $quantity === 1 ? 'a full set' : "{$quantity} full sets";

                throw new RuntimeException("Product {$card->title} does not have enough quantity to create {$suffix}.");
            }
        });

        DB::transaction(function () use ($cardsToUpdate, $fullSet, $quantity): void {
            ShopProductVariant::query()
                ->whereIn('product_id', $cardsToUpdate->pluck('id'))
                ->decrement('quantity', $quantity);

            $fullSet->variants()->first()?->increment('quantity', $quantity);
        });
    }
}
