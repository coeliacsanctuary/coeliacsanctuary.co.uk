<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPaymentRefund;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ShopStatsRow extends DashboardStatsRow
{
    #[Override]
    protected ?string $heading = 'Shop';

    /** @return array<Stat> */
    protected function getStats(): array
    {
        return [
            $this->stat('Income', $this->income(...), $this->money(...)),
            $this->stat('Orders', fn (CarbonImmutable $from, CarbonImmutable $to): int => $this->orders($from, $to)->count(), $this->count(...)),
            $this->stat('Average order value', $this->averageOrderValue(...), $this->money(...)),
            $this->stat('Conversion', $this->conversion(...), fn (int|float $value): string => round($value, 1) . '%'),
        ];
    }

    /** @return Builder<ShopOrder> */
    protected function orders(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return ShopOrder::query()
            ->whereNotNull('order_key')
            ->whereIn('state_id', [OrderState::PAID, OrderState::READY, OrderState::SHIPPED])
            ->whereBetween('shop_orders.created_at', [$from, $to]);
    }

    protected function payments(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) $this->orders($from, $to)
            ->join('shop_payments', 'shop_payments.order_id', '=', 'shop_orders.id')
            ->sum('shop_payments.total');
    }

    protected function income(CarbonImmutable $from, CarbonImmutable $to): float
    {
        $refunds = (int) ShopPaymentRefund::query()->whereBetween('created_at', [$from, $to])->sum('amount');

        return ($this->payments($from, $to) - $refunds) / 100;
    }

    protected function averageOrderValue(CarbonImmutable $from, CarbonImmutable $to): float
    {
        $orders = $this->orders($from, $to)->count();

        if ($orders === 0) {
            return 0;
        }

        return $this->payments($from, $to) / $orders / 100;
    }

    protected function conversion(CarbonImmutable $from, CarbonImmutable $to): float
    {
        $baskets = ShopOrder::query()->whereBetween('created_at', [$from, $to])->count();

        if ($baskets === 0) {
            return 0;
        }

        return $this->orders($from, $to)->count() / $baskets * 100;
    }

    protected function money(int|float $value): string
    {
        return '£' . number_format($value, 2);
    }
}
