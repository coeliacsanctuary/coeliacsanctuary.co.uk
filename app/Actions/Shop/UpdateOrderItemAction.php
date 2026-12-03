<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;

class UpdateOrderItemAction
{
    public function handle(ShopOrderItem $item, ShopProduct $product, ?ShopProductVariant $variant = null): void
    {
        /** @var ShopProductVariant $oldVariant */
        $oldVariant = ShopProductVariant::query()->withoutGlobalScopes()->findOrFail($item->product_variant_id);

        /** @var ShopProductVariant $newVariant */
        $newVariant = $variant ?? $product->variants()->withoutGlobalScopes()->firstOrFail();

        $item->update(['product_id' => $product->id]);

        if ($oldVariant->id === $newVariant->id) {
            return;
        }

        $item->update([
            'product_title' => $product->title,
            'product_variant_id' => $newVariant->id,
        ]);

        $oldVariant->increment('quantity', $item->quantity);
        $newVariant->decrement('quantity', $item->quantity);
    }
}
