<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Api\V1\Controllers\EatingOut\TripPlanner;

use App\Actions\EatingOut\TripPlanner\GetTripStopsAction;
use App\Actions\EatingOut\TripPlanner\GetTripTownsAction;
use App\Enums\EatingOut\TripSummaryStatus;
use App\Models\EatingOut\EateryTrip;
use App\Pipelines\EatingOut\GetEateries\TripEateriesPipeline;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GetControllerTest extends TestCase
{
    protected EateryTrip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->trip = $this->create(EateryTrip::class);
    }

    #[Test]
    public function itErrorsWithOutASourceHttpHeader(): void
    {
        $this->getJson(route('api.v1.eating-out.trip-planner.get', ['eateryTrip' => $this->trip->key]))->assertForbidden();
    }

    #[Test]
    public function itReturnsNotFoundForAnUnknownTrip(): void
    {
        $this->makeRequest('NOTATRIP')->assertNotFound();
    }

    #[Test]
    public function itReturnsTheTripAndItsEateries(): void
    {
        $this->expectPipelineToRun(TripEateriesPipeline::class, collect([['id' => 1]]));

        $this->makeRequest()
            ->assertOk()
            ->assertJsonPath('data.trip', [
                'key' => $this->trip->key,
                'points' => $this->trip->refresh()->points,
                'distance' => 2,
                'stopInterval' => null,
                'route' => [
                    'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@',
                    'distance' => 57381.5,
                    'duration' => 3222.9,
                ],
            ])
            ->assertJsonPath('data.eateries', [['id' => 1]]);
    }

    #[Test]
    public function itReturnsTheStopsForTheTrip(): void
    {
        $this->trip->update(['stop_interval' => 60]);

        $stops = [['number' => 1, 'type' => 'suggested', 'label' => null, 'duration' => 3600.5, 'distanceAlongRoute' => 90000.5, 'lat' => 53.5, 'lng' => -2.3]];

        $this->expectAction(GetTripStopsAction::class, [Mockery::any(), $this->trip->points, 60], return: $stops);

        $this->makeRequest()
            ->assertJsonPath('data.trip.stopInterval', 60)
            ->assertJsonPath('data.stops', $stops);
    }

    #[Test]
    public function itDoesNotReturnTheEditToken(): void
    {
        $this->makeRequest()
            ->assertOk()
            ->assertDontSee($this->trip->edit_token)
            ->assertDontSee('edit_token');
    }

    #[Test]
    public function itRecordsTheVisit(): void
    {
        $this->freezeSecond();

        $this->makeRequest();

        $this->assertSame(now()->toDateTimeString(), $this->trip->refresh()->last_visited_at?->toDateTimeString());
    }

    #[Test]
    public function itReturnsAPendingSummaryWithoutAnyContent(): void
    {
        $this->trip->update(['ai_summary_status' => TripSummaryStatus::PENDING]);

        $this->makeRequest()->assertJsonPath('data.summary', ['status' => 'pending', 'overview' => null, 'stops' => []]);
    }

    #[Test]
    public function itReturnsTheSummarySplitIntoParagraphs(): void
    {
        $this->trip->update([
            'ai_summary' => [
                'overview' => "A lovely drive.\n\nPlenty of places to eat.",
                'stops' => [['number' => 2, 'summary' => "Stop two.\n\nTry the cafe."]],
            ],
            'ai_summary_status' => TripSummaryStatus::READY,
        ]);

        $this->makeRequest()->assertJsonPath('data.summary', [
            'status' => 'ready',
            'overview' => ['A lovely drive.', 'Plenty of places to eat.'],
            'stops' => [['number' => 2, 'summary' => ['Stop two.', 'Try the cafe.']]],
        ]);
    }

    #[Test]
    public function itReturnsTheTownsForTheTrip(): void
    {
        $towns = [null, ['name' => 'Llangollen', 'link' => '/wheretoeat/denbighshire/llangollen']];

        $this->expectAction(GetTripTownsAction::class, [$this->trip->points], return: $towns);

        $this->makeRequest()->assertJsonPath('data.towns', $towns);
    }

    #[Test]
    public function itPassesAnyFiltersToThePipeline(): void
    {
        $this->mock(TripEateriesPipeline::class)
            ->shouldReceive('run')
            ->withArgs(fn (...$args): bool => $args[2] === [
                'categories' => ['wte', 'att'],
                'venueTypes' => ['cafe'],
                'features' => ['takeaway'],
            ])
            ->once()
            ->andReturn(collect());

        $this->makeRequest(filters: ['category' => 'wte,att', 'venueType' => 'cafe', 'feature' => 'takeaway'])->assertOk();
    }

    #[Test]
    public function itDoesNotFilterTheEateriesWithoutAnyFilters(): void
    {
        $this->mock(TripEateriesPipeline::class)
            ->shouldReceive('run')
            ->withArgs(fn (...$args): bool => $args[2] === ['categories' => null, 'venueTypes' => null, 'features' => null])
            ->once()
            ->andReturn(collect());

        $this->makeRequest()->assertOk();
    }

    protected function makeRequest(?string $key = null, string $source = 'bar', array $filters = []): TestResponse
    {
        return $this->getJson(
            route('api.v1.eating-out.trip-planner.get', ['eateryTrip' => $key ?? $this->trip->key, 'filter' => $filters]),
            ['x-coeliac-source' => $source],
        );
    }
}
