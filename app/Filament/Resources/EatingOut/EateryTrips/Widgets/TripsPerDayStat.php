<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryTrips\Widgets;

use App\Filament\Widgets\FilteredStatWidget;
use App\Models\EatingOut\EateryTrip;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class TripsPerDayStat extends FilteredStatWidget
{
    protected function stat(): Stat
    {
        $trips = $this->tripsPerDay();

        return Stat::make('Trips Per Day', number_format(array_sum($trips)))
            ->chart($trips)
            ->color('primary')
            ->key('trips-per-day');
    }

    /** @return array<string, int> */
    protected function tripsPerDay(): array
    {
        $start = today()->subDays($this->days() - 1);
        $end = today();

        $trips = EateryTrip::query()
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
            $data[$date->format('d/m')] = (int) ($trips[$date->toDateString()] ?? 0);
        }

        return $data;
    }
}
