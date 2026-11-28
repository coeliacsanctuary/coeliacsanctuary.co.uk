<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryTrips\Widgets;

use App\Filament\Resources\EatingOut\EateryTrips\Widgets\TripsRevisitedStat;
use App\Models\EatingOut\EateryTrip;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class TripsRevisitedStatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));
    }

    #[Test]
    public function itCountsTripsVisitedMoreThanAnHourAfterTheyWereCreated(): void
    {
        $this->trip(created: '2026-11-01 09:00:00', visited: '2026-11-24 09:00:00');
        $this->trip(created: '2026-11-24 09:00:00', visited: '2026-11-24 10:30:00');
        $this->trip(created: '2026-11-24 09:00:00', visited: '2026-11-24 09:30:00');
        $this->trip(created: '2026-11-24 09:00:00', visited: null);

        $this->assertSame('2', $this->stat()->getValue());

        Livewire::test(TripsRevisitedStat::class)->assertSeeTextInOrder(['Trips Revisited', '2']);
    }

    #[Test]
    public function itCountsByWhenTheTripWasLastVisited(): void
    {
        $this->trip(created: '2026-11-20 09:00:00', visited: '2026-11-10 09:00:00');
        $this->trip(created: '2026-09-01 09:00:00', visited: '2026-11-24 09:00:00');

        $this->assertSame('1', $this->stat()->getValue());
    }

    #[Test]
    public function itCountsThirtyDaysWhenFiltered(): void
    {
        $this->trip(created: '2026-11-01 09:00:00', visited: '2026-11-24 09:00:00');
        $this->trip(created: '2026-11-01 09:00:00', visited: '2026-11-10 09:00:00');

        $this->assertSame('2', $this->stat('30')->getValue());
    }

    protected function trip(string $created, ?string $visited): EateryTrip
    {
        return $this->create(EateryTrip::class, [
            'created_at' => Carbon::parse($created),
            'last_visited_at' => $visited ? Carbon::parse($visited) : null,
        ]);
    }

    protected function stat(string $filter = '7'): Stat
    {
        $widget = Livewire::test(TripsRevisitedStat::class)->set('filter', $filter)->instance();

        $this->assertInstanceOf(TripsRevisitedStat::class, $widget);

        return (new ReflectionMethod($widget, 'stat'))->invoke($widget);
    }
}
