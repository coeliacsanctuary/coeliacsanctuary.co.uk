<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Controllers\EatingOut\Lookup;

use App\Actions\EatingOut\GetPlaceLocationAction;
use App\Http\Api\V1\Requests\EatingOut\LookupGetRequest;
use RuntimeException;

class GetController
{
    public function __invoke(string $placeId, LookupGetRequest $request, GetPlaceLocationAction $getPlaceLocationAction): array
    {
        try {
            $latLng = $getPlaceLocationAction->handle($placeId, $request->string('sessionToken')->toString());
        } catch (RuntimeException) {
            abort(404);
        }

        return [
            'data' => $latLng->toLatLng(),
        ];
    }
}
