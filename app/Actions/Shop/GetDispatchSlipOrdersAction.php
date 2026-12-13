<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

class GetDispatchSlipOrdersAction
{
    /** @return Collection<int, ShopOrder> */
    public function handle(string $ids): Collection
    {
        $withoutScopes = fn (Relation $relation) => $relation->withoutGlobalScopes();

        return ShopOrder::query()
            ->when(
                $ids === 'all',
                fn (Builder $query) => $query->where('state_id', OrderState::PAID),
                fn (Builder $query) => $query->whereIn('id', Str::of($ids)->explode(',')),
            )
            ->with([
                'items' => $withoutScopes,
                'items.variant' => $withoutScopes,
                'digitalItems' => $withoutScopes,
                'payment',
                'address',
                'discountCode',
                'refunds',
            ])
            ->where('is_digital_only', false)
            ->get();
    }
}
