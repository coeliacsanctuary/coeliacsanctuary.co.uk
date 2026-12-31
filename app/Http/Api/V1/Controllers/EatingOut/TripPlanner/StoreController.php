<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Controllers\EatingOut\TripPlanner;

use App\Actions\EatingOut\TripPlanner\CreateTripAction;
use App\Http\Api\V1\Requests\EatingOut\TripPlannerCreateRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StoreController
{
    public function __invoke(TripPlannerCreateRequest $request, CreateTripAction $createTripAction): JsonResponse
    {
        try {
            $trip = $createTripAction->handle($request->points(), $request->integer('distance'), $request->stopInterval());
        } catch (RequestException) {
            throw ValidationException::withMessages(['route' => 'Sorry, there was an error planning your trip, please try again.']);
        }

        return new JsonResponse([
            'data' => [
                'key' => $trip->key,
                'edit_token' => $trip->edit_token,
            ],
        ], JsonResponse::HTTP_CREATED);
    }
}
