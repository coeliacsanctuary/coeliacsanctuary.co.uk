<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderReviews\Widgets;

use App\Filament\Widgets\FilteredStatWidget;
use App\Models\Shop\ShopOrderReview;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class OrderReviewsStat extends FilteredStatWidget
{
    protected function stat(): Stat
    {
        return $this->countStat(
            'Reviews',
            fn (CarbonInterface $from, CarbonInterface $to): int => ShopOrderReview::query()->whereBetween('created_at', [$from, $to])->count(),
        )->chart($this->reviewsPerDay());
    }

    /** @return array<string, int> */
    protected function reviewsPerDay(): array
    {
        $start = today()->subDays($this->days() - 1);
        $end = today();

        $reviews = ShopOrderReview::query()
            ->where('created_at', '>=', $start)
            ->groupBy('day')
            ->select([
                DB::raw('DATE(`created_at`) as day'),
                DB::raw('COUNT(*) as total'),
            ])
            ->toBase()
            ->pluck('total', 'day');

        $data = [];

        for ($date = $start->copy(); $date->lessThanOrEqualTo($end); $date->addDay()) {
            $data[$date->format('d/m')] = (int) ($reviews[$date->toDateString()] ?? 0);
        }

        return $data;
    }
}
