<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopPayment;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

class ShopIncomeStat extends FilteredStatWidget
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
        $income = $this->incomePerDay();

        $help = svg('heroicon-o-question-mark-circle', 'inline size-4 text-gray-400')->toHtml();

        $label = new HtmlString("Total Income Over Time Period <span x-tooltip=\"{ content: 'Including Postage', theme: \$store.theme }\">{$help}</span>");

        return Stat::make($label, '£' . number_format(array_sum($income), 2))
            ->chart($income)
            ->color('primary')
            ->key('order-income');
    }

    /** @return array{filters: array<int|string, string>} */
    protected function getViewData(): array
    {
        return [
            'filters' => [
                '7' => '7 Days',
                '14' => '14 Days',
                'mtd' => 'Month To Date',
                '30' => '30 Days',
                '60' => '60 Days',
                '90' => '90 Days',
            ],
        ];
    }

    protected function start(): CarbonInterface
    {
        if ($this->filter === 'mtd') {
            return today()->startOfMonth();
        }

        return today()->subDays(((int) $this->filter ?: 7) - 1);
    }

    /** @return array<string, float> */
    protected function incomePerDay(): array
    {
        $start = $this->start();

        $orderType = $this->digitalOnly ? 'digital' : 'physical';

        /** @var array<string, float> */
        return Cache::remember("filament-shop-income-{$orderType}-{$this->filter}", now()->addMinutes(5), function () use ($start): array {
            $income = ShopPayment::query()
                ->whereHas('order', fn (Builder $query) => $query
                    ->whereIn('state_id', [OrderState::PAID, OrderState::READY, OrderState::SHIPPED])
                    ->where('is_digital_only', $this->digitalOnly))
                ->where('created_at', '>=', $start)
                ->groupBy('day')
                ->select([
                    DB::raw('DATE(`created_at`) as day'),
                    DB::raw('SUM(`total`) as total'),
                ])
                ->toBase()
                ->pluck('total', 'day');

            $data = [];

            for ($date = $start->copy(); $date->lessThanOrEqualTo(today()); $date->addDay()) {
                $data[$date->format('d/m')] = ((int) ($income[$date->toDateString()] ?? 0)) / 100;
            }

            return $data;
        });
    }
}
