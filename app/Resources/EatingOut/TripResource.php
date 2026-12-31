<?php

declare(strict_types=1);

namespace App\Resources\EatingOut;

use App\Models\EatingOut\EateryTrip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EateryTrip */
class TripResource extends JsonResource
{
    /** @return array{key: string, points: array<int, array{label: string, lat: float, lng: float}>, distance: int, stopInterval: int | null, route: array{geometry: string, distance: float, duration: float}} */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'points' => $this->points,
            'distance' => $this->distance,
            'stopInterval' => $this->stop_interval,
            'route' => [
                'geometry' => $this->geometry,
                'distance' => $this->route_distance,
                'duration' => $this->route_duration,
            ],
        ];
    }
}
