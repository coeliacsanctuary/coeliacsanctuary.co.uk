<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryTrips\Tables;

use App\Enums\EatingOut\TripSummaryStatus;
use App\Filament\Resources\EatingOut\EateryTrips\Pages\ListEateryTrips;
use App\Models\EatingOut\EateryTrip;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EateryTripsTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itShowsTheNewestTripsFirst(): void
    {
        $old = $this->create(EateryTrip::class, ['created_at' => now()->subDays(2)]);
        $new = $this->create(EateryTrip::class, ['created_at' => now()]);
        $middle = $this->create(EateryTrip::class, ['created_at' => now()->subDay()]);

        Livewire::test(ListEateryTrips::class)
            ->assertCanSeeTableRecords([$new, $middle, $old], inOrder: true);
    }

    #[Test]
    public function itSearchesByTheTripKey(): void
    {
        $trip = $this->create(EateryTrip::class);
        $other = $this->create(EateryTrip::class);

        Livewire::test(ListEateryTrips::class)
            ->searchTable($trip->key)
            ->assertCanSeeTableRecords([$trip])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function itShowsTheFirstAndLastPointsAsTheTrip(): void
    {
        $trip = $this->create(EateryTrip::class, ['points' => [
            ['label' => 'Crewe, England, United Kingdom', 'lat' => 53.1, 'lng' => -2.44],
            ['label' => 'Stoke, England, United Kingdom', 'lat' => 53.0, 'lng' => -2.18],
            ['label' => 'Manchester, England, United Kingdom', 'lat' => 53.48, 'lng' => -2.24],
        ]]);

        Livewire::test(ListEateryTrips::class)
            ->assertTableColumnFormattedStateSet('key', 'Crewe → Manchester', $trip)
            ->assertTableColumnStateSet('via_points', 1, $trip);
    }

    #[Test]
    public function itShowsNoViaPointsForADirectTrip(): void
    {
        $trip = $this->create(EateryTrip::class);

        Livewire::test(ListEateryTrips::class)
            ->assertTableColumnStateSet('via_points', 0, $trip);
    }

    #[Test]
    public function itShowsTheDistancesAndDrivingTime(): void
    {
        $trip = $this->create(EateryTrip::class, ['distance' => 5, 'route_distance' => 57381.5, 'route_duration' => 9000]);

        Livewire::test(ListEateryTrips::class)
            ->assertTableColumnFormattedStateSet('distance', '5 miles', $trip)
            ->assertTableColumnFormattedStateSet('route_distance', '35.7 miles', $trip)
            ->assertTableColumnFormattedStateSet('route_duration', '2h 30m', $trip);
    }

    #[Test]
    #[DataProvider('stopIntervals')]
    public function itShowsTheStopInterval(?int $interval, string $expected): void
    {
        $trip = $this->create(EateryTrip::class, ['stop_interval' => $interval]);

        Livewire::test(ListEateryTrips::class)
            ->assertTableColumnStateSet('stop_interval', $expected, $trip);
    }

    /** @return array<string, array{int | null, string}> */
    public static function stopIntervals(): array
    {
        return [
            'none' => [null, 'None'],
            'every hour' => [60, 'Every hour'],
            'every 1½ hours' => [90, 'Every 1½ hours'],
            'every 2 hours' => [120, 'Every 2 hours'],
            'every 3 hours' => [180, 'Every 3 hours'],
        ];
    }

    #[Test]
    public function itShowsTheSummaryStatus(): void
    {
        $trip = $this->create(EateryTrip::class, ['ai_summary_status' => TripSummaryStatus::READY]);

        Livewire::test(ListEateryTrips::class)
            ->assertTableColumnStateSet('ai_summary_status', 'Ready', $trip);
    }

    #[Test]
    public function itShowsADashWhenThereIsNoSummary(): void
    {
        $trip = $this->create(EateryTrip::class);

        Livewire::test(ListEateryTrips::class)
            ->assertTableColumnStateSet('ai_summary_status', '-', $trip);
    }

    #[Test]
    public function itLinksToThePublicTrip(): void
    {
        $trip = $this->create(EateryTrip::class);

        Livewire::test(ListEateryTrips::class)
            ->assertActionHasUrl(TestAction::make('view')->table($trip), route('eating-out.trip-planner.show', ['eateryTrip' => $trip]))
            ->assertActionShouldOpenUrlInNewTab(TestAction::make('view')->table($trip));
    }
}
