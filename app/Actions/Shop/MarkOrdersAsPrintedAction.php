<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class MarkOrdersAsPrintedAction
{
    public function handle(string $ids): void
    {
        ShopOrder::query()
            ->when(
                $ids === 'all',
                fn (Builder $query) => $query->where('state_id', OrderState::PAID),
                fn (Builder $query) => $query->whereIn('id', Str::of($ids)->explode(',')),
            )
            ->where('is_digital_only', false)
            ->where('state_id', '!=', OrderState::SHIPPED)
            ->each(fn (ShopOrder $order) => $order->update(['state_id' => OrderState::READY]));
    }
}
