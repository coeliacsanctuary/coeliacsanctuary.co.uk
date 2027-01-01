<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Controllers\EatingOut\TripPlanner;

use App\Actions\EatingOut\TripPlanner\UpdateTripAction;
use App\Http\Api\V1\Requests\EatingOut\TripPlannerUpdateRequest;
use App\Models\EatingOut\EateryTrip;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class UpdateController
{
    public function __invoke(EateryTrip $eateryTrip, TripPlannerUpdateRequest $request, UpdateTripAction $updateTripAction): Response
    {
        try {
            $updateTripAction->handle($eateryTrip, $request->points(), $request->integer('distance'), $request->stopInterval());
        } catch (RequestException) {
            throw ValidationException::withMessages(['route' => 'Sorry, there was an error planning your trip, please try again.']);
        }

        return response()->noContent();
    }
}
