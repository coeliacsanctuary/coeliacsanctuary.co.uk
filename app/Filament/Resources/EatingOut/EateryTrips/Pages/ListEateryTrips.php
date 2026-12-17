<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryTrips\Pages;

use App\Filament\Resources\EatingOut\EateryTrips\EateryTripResource;
use App\Filament\Resources\EatingOut\EateryTrips\Widgets\TripsPerDayStat;
use App\Filament\Resources\EatingOut\EateryTrips\Widgets\TripsPlannedStat;
use App\Filament\Resources\EatingOut\EateryTrips\Widgets\TripsRevisitedStat;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListEateryTrips extends ListRecords
{
    #[Override]
    protected static string $resource = EateryTripResource::class;

    /** @return array<int, class-string> */
    protected function getHeaderWidgets(): array
    {
        return [
            TripsPlannedStat::class,
            TripsPerDayStat::class,
            TripsRevisitedStat::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 3;
    }
}
