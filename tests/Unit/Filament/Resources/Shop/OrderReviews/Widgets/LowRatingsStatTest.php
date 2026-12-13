<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderReviews\Widgets;

use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use App\Filament\Resources\Shop\OrderReviews\Widgets\LowRatingsStat;
use App\Models\Shop\ShopOrderReviewItem;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class LowRatingsStatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));
    }

    #[Test]
    public function itCountsTheProductsRatedThreeStarsOrFewerInThePastSevenDaysByDefault(): void
    {
        $this->item(1, '2026-11-25 09:00:00');
        $this->item(3, '2026-11-20 09:00:00');
        $this->item(4, '2026-11-24 09:00:00');
        $this->item(2, '2026-11-10 09:00:00');

        $this->assertSame('2', $this->stat()->getValue());

        Livewire::test(LowRatingsStat::class)->assertSeeTextInOrder(['Low Ratings', '2']);
    }

    #[Test]
    public function itCountsThirtyOrNinetyDaysWhenFiltered(): void
    {
        $this->item(1, '2026-11-25 09:00:00');
        $this->item(2, '2026-11-10 09:00:00');
        $this->item(3, '2026-09-10 09:00:00');

        $this->assertSame('2', $this->stat('30')->getValue());
        $this->assertSame('3', $this->stat('90')->getValue());
    }

    #[Test]
    public function itLinksToTheReviewsFilteredToThreeStarsOrFewer(): void
    {
        $this->assertSame(
            OrderReviewResource::getUrl('index', ['filters' => ['low_rating' => ['isActive' => true]]]),
            $this->stat()->getUrl(),
        );
    }

    protected function item(int $rating, string $at): ShopOrderReviewItem
    {
        return $this->create(ShopOrderReviewItem::class, ['rating' => $rating, 'created_at' => Carbon::parse($at)]);
    }

    protected function stat(string $filter = '7'): Stat
    {
        $widget = Livewire::test(LowRatingsStat::class)->set('filter', $filter)->instance();

        $this->assertInstanceOf(LowRatingsStat::class, $widget);

        return new ReflectionMethod($widget, 'stat')->invoke($widget);
    }
}
