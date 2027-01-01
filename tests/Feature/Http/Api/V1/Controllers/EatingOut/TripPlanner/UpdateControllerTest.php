<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Api\V1\Controllers\EatingOut\TripPlanner;

use App\Actions\EatingOut\TripPlanner\UpdateTripAction;
use App\Models\EatingOut\EateryTrip;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\RequestFactories\TripPlannerRequestFactory;
use Tests\TestCase;

class UpdateControllerTest extends TestCase
{
    protected EateryTrip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->trip = $this->create(EateryTrip::class);
    }

    public static function invalidPayloads(): array
    {
        return [
            'points missing' => [['points' => null], 'points'],
            'only one point' => [['points' => [['label' => 'Crewe', 'lat' => 53.1, 'lng' => -2.44]]], 'points'],
            'more than five via points' => [['points' => array_fill(0, 8, ['label' => 'Crewe', 'lat' => 53.1, 'lng' => -2.44])], 'points'],
            'point without a label' => [['points' => [['lat' => 53.1, 'lng' => -2.44], ['label' => 'Manchester', 'lat' => 53.48, 'lng' => -2.24]]], 'points.0.label'],
            'point without a lat' => [['points' => [['label' => 'Crewe', 'lng' => -2.44], ['label' => 'Manchester', 'lat' => 53.48, 'lng' => -2.24]]], 'points.0.lat'],
            'point with a non numeric lng' => [['points' => [['label' => 'Crewe', 'lat' => 53.1, 'lng' => 'foo'], ['label' => 'Manchester', 'lat' => 53.48, 'lng' => -2.24]]], 'points.0.lng'],
            'distance missing' => [['distance' => null], 'distance'],
            'distance under a mile' => [['distance' => 0.5], 'distance'],
            'distance over ten miles' => [['distance' => 11], 'distance'],
            'stop interval not on the list' => [['stop_interval' => 45], 'stop_interval'],
        ];
    }

    #[Test]
    public function itErrorsWithOutASourceHttpHeader(): void
    {
        $this->dontExpectAction(UpdateTripAction::class);

        $this->patchJson(
            route('api.v1.eating-out.trip-planner.update', ['eateryTrip' => $this->trip->key]),
            [...TripPlannerRequestFactory::new()->create(), 'edit_token' => $this->trip->edit_token],
        )->assertForbidden();
    }

    #[Test]
    public function itReturnsNotFoundForAnUnknownTrip(): void
    {
        $this->makeRequest(key: 'NOTATRIP')->assertNotFound();
    }

    #[Test]
    public function itIsForbiddenWithoutTheEditToken(): void
    {
        $this->dontExpectAction(UpdateTripAction::class);

        $this->makeRequest(['edit_token' => null])->assertForbidden();
    }

    #[Test]
    public function itIsForbiddenWithAWrongToken(): void
    {
        $this->dontExpectAction(UpdateTripAction::class);

        $this->makeRequest(['edit_token' => 'not-the-token'])->assertForbidden();
    }

    #[Test]
    public function itIsForbiddenWithAnotherTripsToken(): void
    {
        $this->dontExpectAction(UpdateTripAction::class);

        $this->makeRequest(['edit_token' => $this->create(EateryTrip::class)->edit_token])->assertForbidden();
    }

    #[Test]
    #[DataProvider('invalidPayloads')]
    public function itReturnsAValidationErrorForAnInvalidPayload(array $params, string $field): void
    {
        $this->dontExpectAction(UpdateTripAction::class);

        $this->makeRequest($params)->assertJsonValidationErrorFor($field);
    }

    #[Test]
    public function itUpdatesTheTripWithThePointsDistanceAndStopInterval(): void
    {
        $this->expectAction(UpdateTripAction::class, [
            Mockery::on(fn (EateryTrip $trip): bool => $trip->is($this->trip)),
            [
                ['label' => 'Crewe, England, United Kingdom', 'lat' => 53.1, 'lng' => -2.44],
                ['label' => 'Manchester, England, United Kingdom', 'lat' => 53.48, 'lng' => -2.24],
            ],
            3,
            90,
        ], return: $this->trip);

        $this->makeRequest(['distance' => 3, 'stop_interval' => 90])->assertNoContent();
    }

    #[Test]
    public function itReturnsAnErrorWhenTheRouteCannotBePlanned(): void
    {
        $this->expectAction(UpdateTripAction::class, then: fn ($expectation) => $expectation->andThrow(new RequestException(new Response(new Psr7Response(500)))));

        $this->makeRequest()
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['route' => 'Sorry, there was an error planning your trip, please try again.']);
    }

    protected function makeRequest(array $params = [], ?string $key = null, string $source = 'bar'): TestResponse
    {
        return $this->patchJson(
            route('api.v1.eating-out.trip-planner.update', ['eateryTrip' => $key ?? $this->trip->key]),
            [...TripPlannerRequestFactory::new()->create(), 'edit_token' => $this->trip->edit_token, ...$params],
            ['x-coeliac-source' => $source],
        );
    }
}
