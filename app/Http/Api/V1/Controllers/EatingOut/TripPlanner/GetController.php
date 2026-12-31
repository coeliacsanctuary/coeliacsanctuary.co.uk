<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Controllers\EatingOut\TripPlanner;

use App\Actions\EatingOut\TripPlanner\GetTripStopsAction;
use App\Actions\EatingOut\TripPlanner\GetTripTownsAction;
use App\Models\EatingOut\EateryTrip;
use App\Pipelines\EatingOut\GetEateries\TripEateriesPipeline;
use App\Resources\EatingOut\TripResource;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GetController
{
    public function __invoke(
        EateryTrip $eateryTrip,
        Request $request,
        TripEateriesPipeline $tripEateriesPipeline,
        GetTripStopsAction $getTripStopsAction,
        GetTripTownsAction $getTripTownsAction,
    ): array {
        $eateryTrip->recordVisit();

        $route = $eateryTrip->toTripRoute();

        /** @var array{categories: string[] | null, features: string[] | null, venueTypes: string[] | null} $filters */
        $filters = [
            'categories' => $request->filled('filter.category') ? explode(',', $request->string('filter.category')->toString()) : null,
            'venueTypes' => $request->filled('filter.venueType') ? explode(',', $request->string('filter.venueType')->toString()) : null,
            'features' => $request->filled('filter.feature') ? explode(',', $request->string('filter.feature')->toString()) : null,
        ];

        return [
            'data' => [
                'trip' => new TripResource($eateryTrip),
                'stops' => $getTripStopsAction->handle($route, $eateryTrip->points, $eateryTrip->stop_interval),
                'summary' => [
                    'status' => $eateryTrip->ai_summary_status?->value,
                    'overview' => $eateryTrip->ai_summary ? Str::explode($eateryTrip->ai_summary['overview'], "\n\n") : null,
                    'stops' => collect($eateryTrip->ai_summary['stops'] ?? [])
                        ->map(fn (array $stop): array => [
                            'number' => $stop['number'],
                            'summary' => Str::explode($stop['summary'], "\n\n"),
                        ])
                        ->values(),
                ],
                'towns' => $getTripTownsAction->handle($eateryTrip->points),
                'eateries' => $tripEateriesPipeline->run(
                    route: $route,
                    radius: $eateryTrip->distance,
                    filters: $filters,
                ),
            ],
        ];
    }
}
