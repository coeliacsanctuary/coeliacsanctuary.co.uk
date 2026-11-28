<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryTrips\Widgets;

use App\Filament\Resources\EatingOut\EateryTrips\Widgets\TripsPlannedStat;
use App\Models\EatingOut\EateryTrip;
use Carbon\Carbon;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class TripsPlannedStatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));
    }

    #[Test]
    public function itCountsTheTripsPlannedInThePastSevenDaysByDefault(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-19 13:00:00');
        $this->trip('2026-11-10 10:00:00');

        $this->assertSame('2', $this->stat()->getValue());

        Livewire::test(TripsPlannedStat::class)->assertSeeTextInOrder(['Trips Planned', '2']);
    }

    #[Test]
    public function itCountsThirtyOrNinetyDaysWhenFiltered(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-10 10:00:00');
        $this->trip('2026-09-10 10:00:00');

        $this->assertSame('2', $this->stat('30')->getValue());
        $this->assertSame('3', $this->stat('90')->getValue());
    }

    #[Test]
    public function itFallsBackToSevenDaysForAnUnknownFilter(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-10 10:00:00');

        $this->assertSame('1', $this->stat('365')->getValue());
    }

    #[Test]
    public function itShowsAnIncreaseAgainstThePreviousPeriod(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-24 09:00:00');
        $this->trip('2026-11-23 09:00:00');
        $this->trip('2026-11-15 09:00:00');
        $this->trip('2026-11-14 09:00:00');

        $stat = $this->stat();

        $this->assertSame('50% Increase', $stat->getDescription());
        $this->assertSame(Heroicon::ArrowTrendingUp, $stat->getDescriptionIcon());
        $this->assertSame('success', $stat->getDescriptionColor());
    }

    #[Test]
    public function itShowsADecreaseAgainstThePreviousPeriod(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-15 09:00:00');
        $this->trip('2026-11-14 09:00:00');
        $this->trip('2026-11-13 09:00:00');
        $this->trip('2026-11-12 09:00:00');

        $stat = $this->stat();

        $this->assertSame('75% Decrease', $stat->getDescription());
        $this->assertSame(Heroicon::ArrowTrendingDown, $stat->getDescriptionIcon());
        $this->assertSame('danger', $stat->getDescriptionColor());
    }

    #[Test]
    public function itShowsNoIncreaseWhenBothPeriodsMatch(): void
    {
        $this->trip('2026-11-25 09:00:00');
        $this->trip('2026-11-15 09:00:00');

        $stat = $this->stat();

        $this->assertSame('No Increase', $stat->getDescription());
        $this->assertNull($stat->getDescriptionIcon());
    }

    #[Test]
    public function itShowsNoPriorDataWhenThePreviousPeriodIsEmpty(): void
    {
        $this->trip('2026-11-25 09:00:00');

        $this->assertSame('No Prior Data', $this->stat()->getDescription());
    }

    #[Test]
    public function itShowsNoCurrentDataWhenTheCurrentPeriodIsEmpty(): void
    {
        $this->trip('2026-11-15 09:00:00');

        $this->assertSame('No Current Data', $this->stat()->getDescription());
    }

    #[Test]
    public function itHasNoDescriptionWhenBothPeriodsAreEmpty(): void
    {
        $this->assertNull($this->stat()->getDescription());
    }

    protected function trip(string $at): EateryTrip
    {
        return $this->create(EateryTrip::class, ['created_at' => Carbon::parse($at)]);
    }

    protected function stat(string $filter = '7'): Stat
    {
        $widget = Livewire::test(TripsPlannedStat::class)->set('filter', $filter)->instance();

        $this->assertInstanceOf(TripsPlannedStat::class, $widget);

        return (new ReflectionMethod($widget, 'stat'))->invoke($widget);
    }
}
