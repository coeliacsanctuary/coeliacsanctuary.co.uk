<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

class ShopSalesStat extends FilteredStatWidget
{
    #[Locked]
    public bool $digitalOnly = false;

    #[On('orders-updated')]
    public function refreshStat(): void
    {
        //
    }

    protected function stat(): Stat
    {
        $sales = $this->salesPerDay();

        return Stat::make('Total Sales Over Time Period', number_format(array_sum($sales)))
            ->chart($sales)
            ->color('primary')
            ->key('order-sales');
    }

    /** @return array{filters: array<int, string>} */
    protected function getViewData(): array
    {
        return [
            'filters' => [
                '7' => '7 Days',
                '14' => '14 Days',
                '30' => '30 Days',
                '60' => '60 Days',
                '90' => '90 Days',
            ],
        ];
    }

    protected function days(): int
    {
        return (int) $this->filter ?: 7;
    }

    /** @return array<string, int> */
    protected function salesPerDay(): array
    {
        $start = today()->subDays($this->days() - 1);

        $orderType = $this->digitalOnly ? 'digital' : 'physical';

        /** @var array<string, int> */
        return Cache::remember("filament-shop-sales-{$orderType}-{$this->days()}", now()->addMinutes(5), function () use ($start): array {
            $sales = ShopOrder::query()
                ->whereIn('state_id', [OrderState::PAID, OrderState::READY, OrderState::SHIPPED])
                ->where('is_digital_only', $this->digitalOnly)
                ->where('created_at', '>=', $start)
                ->groupBy('day')
                ->select([
                    DB::raw('DATE(`created_at`) as day'),
                    DB::raw('COUNT(*) as total'),
                ])
                ->toBase()
                ->pluck('total', 'day');

            return $this->fillDays($start, fn (string $day): int => (int) ($sales[$day] ?? 0));
        });
    }

    /**
     * @param  callable(string): int  $value
     * @return array<string, int>
     */
    protected function fillDays(CarbonInterface $start, callable $value): array
    {
        $data = [];

        for ($date = $start->copy(); $date->lessThanOrEqualTo(today()); $date->addDay()) {
            $data[$date->format('d/m')] = $value($date->toDateString());
        }

        return $data;
    }
}
