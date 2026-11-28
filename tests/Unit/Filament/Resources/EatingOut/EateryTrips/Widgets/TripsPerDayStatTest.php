<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryTrips\Widgets;

use App\Filament\Resources\EatingOut\EateryTrips\Widgets\TripsPerDayStat;
use App\Models\EatingOut\EateryTrip;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class TripsPerDayStatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));
    }

    #[Test]
    public function itDefaultsToADataPointForEachOfThePastSevenDays(): void
    {
        $this->assertSame(['19/11', '20/11', '21/11', '22/11', '23/11', '24/11', '25/11'], array_keys($this->stat()->getChart() ?? []));
    }

    #[Test]
    public function itShowsThirtyOrNinetyDaysWhenFiltered(): void
    {
        $this->assertCount(30, $this->stat('30')->getChart() ?? []);
        $this->assertCount(90, $this->stat('90')->getChart() ?? []);
    }

    #[Test]
    public function itFallsBackToSevenDaysForAnUnknownFilter(): void
    {
        $this->assertCount(7, $this->stat('365')->getChart() ?? []);
    }

    #[Test]
    public function itCountsTheTripsPlannedEachDayAndFillsEmptyDaysWithZero(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-25 11:00:00');
        $this->trip('2026-11-23 10:00:00');
        $this->trip('2026-11-18 23:00:00');

        $this->assertSame([0, 0, 0, 0, 1, 0, 2], array_values($this->stat()->getChart() ?? []));
    }

    #[Test]
    public function itShowsTheTotalForTheRange(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-23 10:00:00');
        $this->trip('2026-11-01 10:00:00');

        $this->assertSame('2', $this->stat()->getValue());
        $this->assertSame('3', $this->stat('30')->getValue());

        Livewire::test(TripsPerDayStat::class)->assertSeeText('Trips Per Day');
    }

    protected function trip(string $at): EateryTrip
    {
        return $this->create(EateryTrip::class, ['created_at' => Carbon::parse($at)]);
    }

    protected function stat(string $filter = '7'): Stat
    {
        $widget = Livewire::test(TripsPerDayStat::class)->set('filter', $filter)->instance();

        $this->assertInstanceOf(TripsPerDayStat::class, $widget);

        return (new ReflectionMethod($widget, 'stat'))->invoke($widget);
    }
}
