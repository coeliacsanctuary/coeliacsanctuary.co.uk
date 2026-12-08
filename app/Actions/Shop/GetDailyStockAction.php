<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class GetDailyStockAction
{
    /** @return Collection<string, Collection<int, array{title: string, quantity: int}>> */
    public function handle(): Collection
    {
        $withoutScopes = fn (Relation $relation) => $relation->withoutGlobalScopes();

        return ShopOrderItem::query()
            ->whereHas('order', fn (Builder $query) => $query->whereIn('state_id', [OrderState::PAID, OrderState::READY]))
            ->select(['product_variant_id', 'product_id'])
            ->selectRaw('sum(quantity) as quantity')
            ->groupBy(['product_variant_id', 'product_id'])
            ->with([
                'variant' => $withoutScopes,
                'product' => $withoutScopes,
                'product.categories' => $withoutScopes,
            ])
            ->get()
            ->toBase()
            ->groupBy(fn (ShopOrderItem $item): string => $item->product->categories->sortBy('id')->firstOrFail()->title)
            ->sortKeys()
            ->map(fn (Collection $items): Collection => $items
                ->map(fn (ShopOrderItem $item): array => [
                    'title' => $item->variant?->title ? "{$item->product->title} ({$item->variant->title})" : $item->product->title,
                    'quantity' => (int) $item->quantity,
                ])
                ->sortBy('title')
                ->values());
    }
}
