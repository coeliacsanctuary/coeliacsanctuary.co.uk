<?php

declare(strict_types=1);

namespace App\Actions\EatingOut\TripPlanner;

use App\Models\EatingOut\EateryTown;

class GetTripTownsAction
{
    /**
     * @param  array<int, array{label: string, lat: float, lng: float}>  $points
     * @return array<int, array{name: string, link: string} | null>
     */
    public function handle(array $points): array
    {
        return collect($points)
            ->map(function (array $point, int $index): ?array {
                if ($index === 0) {
                    return null;
                }

                $town = app(FindNearestTownAction::class)->handle($point['lat'], $point['lng']);

                if ( ! $town instanceof EateryTown || (float) $town->getAttribute('distance') > 8046.72) {
                    return null;
                }

                return ['name' => $town->town, 'link' => $town->link()];
            })
            ->all();
    }
}
