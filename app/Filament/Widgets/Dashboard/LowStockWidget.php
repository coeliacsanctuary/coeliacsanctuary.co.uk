<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProductVariant;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Override;

class LowStockWidget extends Widget
{
    #[Override]
    protected string $view = 'filament.widgets.dashboard.low-stock';

    #[Override]
    protected int|string|array $columnSpan = 'full';

    /** @return array{variants: Collection<int, array{title: string, quantity: int, perWeek: float, weeksLeft: float, colour: string, url: string}>} */
    protected function getViewData(): array
    {
        return ['variants' => $this->lowStockVariants()];
    }

    /** @return Collection<int, array{title: string, quantity: int, perWeek: float, weeksLeft: float, colour: string, url: string}> */
    protected function lowStockVariants(): Collection
    {
        $now = CarbonImmutable::now();

        $lastThirtyDays = $this->unitsSold($now->subDays(30), $now);
        $nextThirtyDaysLastYear = $this->unitsSold($now->subYear(), $now->subYear()->addDays(30));

        return ShopProductVariant::query()
            ->whereNot('product_id', 22)
            ->with(['product' => fn (Relation $relation) => $relation->withoutGlobalScopes()])
            ->get()
            ->map(function (ShopProductVariant $variant) use ($lastThirtyDays, $nextThirtyDaysLastYear): ?array {
                $perWeek = max($lastThirtyDays[$variant->id] ?? 0, $nextThirtyDaysLastYear[$variant->id] ?? 0) * 7 / 30;

                if ($perWeek <= 0) {
                    return null;
                }

                $weeksLeft = $variant->quantity / $perWeek;

                if ($weeksLeft >= 4) {
                    return null;
                }

                return [
                    'title' => mb_trim("{$variant->product->title} {$variant->title}"),
                    'quantity' => (int) $variant->quantity,
                    'perWeek' => round($perWeek, 1),
                    'weeksLeft' => round($weeksLeft, 1),
                    'colour' => $weeksLeft < 2 ? 'danger' : 'warning',
                    'url' => ProductResource::getUrl('view', ['record' => $variant->product_id]),
                ];
            })
            ->filter()
            ->sortBy('weeksLeft')
            ->values();
    }

    /** @return Collection<int, int> */
    protected function unitsSold(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        /** @var Collection<int, int> */
        return ShopOrderItem::query()
            ->join('shop_orders', 'shop_orders.id', '=', 'shop_order_items.order_id')
            ->whereIn('shop_orders.state_id', [OrderState::PAID, OrderState::READY, OrderState::SHIPPED])
            ->whereBetween('shop_orders.created_at', [$from, $to])
            ->toBase()
            ->selectRaw('shop_order_items.product_variant_id, SUM(shop_order_items.quantity) as sold')
            ->groupBy('shop_order_items.product_variant_id')
            ->pluck('sold', 'product_variant_id')
            ->map(fn (mixed $sold): int => (int) $sold);
    }
}
