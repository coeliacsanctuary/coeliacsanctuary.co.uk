<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryTrips\Widgets;

use App\Filament\Widgets\FilteredStatWidget;
use App\Models\EatingOut\EateryTrip;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TripsRevisitedStat extends FilteredStatWidget
{
    protected function stat(): Stat
    {
        return $this->countStat(
            'Trips Revisited',
            fn (CarbonInterface $from, CarbonInterface $to): int => EateryTrip::query()
                ->whereRaw('last_visited_at > DATE_ADD(created_at, INTERVAL 1 HOUR)')
                ->whereBetween('last_visited_at', [$from, $to])
                ->count(),
        );
    }
}
