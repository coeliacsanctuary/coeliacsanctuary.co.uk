<?php

declare(strict_types=1);

namespace App\Builders\Shop;

use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** @extends Builder<ShopSource> */
class ShopSourceBuilder extends Builder
{
    public function withoutOtherAnswers(): static
    {
        return $this->whereNotLike('source', 'Other (%');
    }

    public function withOrdersCount(?Carbon $from = null, ?Carbon $until = null): static
    {
        $ordersCount = DB::table('shop_order_sources')
            ->selectRaw('count(*)')
            ->join('shop_sources as answers', 'answers.id', '=', 'shop_order_sources.source_id')
            ->where(fn (QueryBuilder $query) => $query
                ->whereColumn('answers.id', 'shop_sources.id')
                ->orWhere(fn (QueryBuilder $query) => $query
                    ->where('shop_sources.source', 'Other')
                    ->whereLike('answers.source', 'Other (%')))
            ->when($from instanceof Carbon || $until instanceof Carbon, fn (QueryBuilder $query) => $query->whereExists(
                ShopPayment::query()
                    ->whereColumn('order_id', 'shop_order_sources.order_id')
                    ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from?->copy()->startOfDay()))
                    ->when($until, fn (Builder $query) => $query->where('created_at', '<=', $until?->copy()->endOfDay()))
            ));

        return $this
            ->select('shop_sources.*')
            ->selectSub($ordersCount, 'orders_count');
    }
}
