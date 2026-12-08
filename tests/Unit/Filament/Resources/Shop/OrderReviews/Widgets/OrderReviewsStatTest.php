<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderReviews\Widgets;

use App\Filament\Resources\Shop\OrderReviews\Widgets\OrderReviewsStat;
use App\Models\Shop\ShopOrderReview;
use Carbon\Carbon;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class OrderReviewsStatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));
    }

    #[Test]
    public function itCountsTheReviewsInThePastSevenDaysByDefault(): void
    {
        $this->review('2026-11-25 09:00:00');
        $this->review('2026-11-19 13:00:00');
        $this->review('2026-11-10 10:00:00');

        $this->assertSame('2', $this->stat()->getValue());

        Livewire::test(OrderReviewsStat::class)->assertSeeTextInOrder(['Reviews', '2']);
    }

    #[Test]
    public function itCountsThirtyOrNinetyDaysWhenFiltered(): void
    {
        $this->review('2026-11-25 09:00:00');
        $this->review('2026-11-10 10:00:00');
        $this->review('2026-09-10 10:00:00');

        $this->assertSame('2', $this->stat('30')->getValue());
        $this->assertSame('3', $this->stat('90')->getValue());
    }

    #[Test]
    public function itComparesAgainstThePreviousPeriod(): void
    {
        $this->review('2026-11-25 09:00:00');
        $this->review('2026-11-24 09:00:00');
        $this->review('2026-11-15 09:00:00');

        $stat = $this->stat();

        $this->assertSame('100% Increase', $stat->getDescription());
        $this->assertSame(Heroicon::ArrowTrendingUp, $stat->getDescriptionIcon());
    }

    #[Test]
    public function itChartsTheReviewsEachDayAndFillsEmptyDaysWithZero(): void
    {
        $this->review('2026-11-25 09:00:00');
        $this->review('2026-11-25 11:00:00');
        $this->review('2026-11-23 10:00:00');

        $chart = $this->stat()->getChart() ?? [];

        $this->assertSame(['19/11', '20/11', '21/11', '22/11', '23/11', '24/11', '25/11'], array_keys($chart));
        $this->assertSame([0, 0, 0, 0, 1, 0, 2], array_values($chart));
        $this->assertCount(30, $this->stat('30')->getChart() ?? []);
    }

    protected function review(string $at): ShopOrderReview
    {
        return $this->create(ShopOrderReview::class, ['created_at' => Carbon::parse($at)]);
    }

    protected function stat(string $filter = '7'): Stat
    {
        $widget = Livewire::test(OrderReviewsStat::class)->set('filter', $filter)->instance();

        $this->assertInstanceOf(OrderReviewsStat::class, $widget);

        return new ReflectionMethod($widget, 'stat')->invoke($widget);
    }
}
