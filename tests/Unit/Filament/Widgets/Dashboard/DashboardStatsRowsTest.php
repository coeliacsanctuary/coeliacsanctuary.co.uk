<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\EngagementStatsRow;
use App\Filament\Widgets\Dashboard\ShopStatsRow;
use App\Models\AskSealiacChat;
use App\Models\AskSealiacChatMessage;
use App\Models\EatingOut\EateryTrip;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopPaymentRefund;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class DashboardStatsRowsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
    }

    #[Test]
    public function shopStatsCoverPaidOrdersIncludingDigitalLessRefunds(): void
    {
        $physical = $this->build(ShopOrder::class)->asPaid()->create();
        $digital = $this->build(ShopOrder::class)->asShipped()->create(['is_digital_only' => true]);
        $this->build(ShopOrder::class)->asBasket()->create();
        $this->build(ShopOrder::class)->asCancelled()->create();

        ShopPayment::query()->where('order_id', $physical->id)->update(['total' => 1500]);
        ShopPayment::query()->where('order_id', $digital->id)->update(['total' => 500]);

        $this->build(ShopPaymentRefund::class)->forPayment($physical->payment)->create(['order_id' => $physical->id, 'amount' => 200]);

        $stats = $this->stats(ShopStatsRow::class);

        $this->assertSame('£18.00', $stats['Income']->getValue());
        $this->assertSame('2', $stats['Orders']->getValue());
        $this->assertSame('£10.00', $stats['Average order value']->getValue());
        $this->assertSame('50%', $stats['Conversion']->getValue());
    }

    #[Test]
    public function monthToDateIsComparedWithTheSamePointLastMonth(): void
    {
        $this->build(ShopOrder::class)->asPaid()->create(['created_at' => '2026-12-05 10:00:00']);
        $this->build(ShopOrder::class)->asPaid()->create(['created_at' => '2026-12-06 10:00:00']);
        $this->build(ShopOrder::class)->asPaid()->create(['created_at' => '2026-11-05 10:00:00']);
        $this->build(ShopOrder::class)->asPaid()->create(['created_at' => '2026-11-20 10:00:00']);

        $orders = $this->stats(ShopStatsRow::class)['Orders'];

        $this->assertSame('2', $orders->getValue());
        $this->assertSame('100% up on this point last month', $orders->getDescription());
    }

    #[Test]
    public function otherPeriodsAreComparedWithThePreviousPeriod(): void
    {
        $this->build(ShopOrder::class)->asPaid()->create(['created_at' => '2026-12-09 10:00:00']);
        $this->build(ShopOrder::class)->asPaid()->create(['created_at' => '2026-12-01 10:00:00']);
        $this->build(ShopOrder::class)->asPaid()->create(['created_at' => '2026-11-30 10:00:00']);

        $orders = $this->stats(ShopStatsRow::class, 'last7')['Orders'];

        $this->assertSame('1', $orders->getValue());
        $this->assertSame('50% down on previous 7 days', $orders->getDescription());
    }

    #[Test]
    public function askSealiacConversationsIgnoreGreetingOnlyChats(): void
    {
        $conversation = $this->create(AskSealiacChat::class);
        $this->build(AskSealiacChatMessage::class)->count(2)->create(['ask_sealiac_chat_id' => $conversation->id]);

        $greeting = $this->create(AskSealiacChat::class);
        $this->create(AskSealiacChatMessage::class, ['ask_sealiac_chat_id' => $greeting->id]);

        $this->assertSame('1', $this->stats(EngagementStatsRow::class)['Ask Sealiac conversations']->getValue());
    }

    #[Test]
    public function tripsRevisitedOnlyCountsVisitsMoreThanAnHourAfterPlanning(): void
    {
        $this->create(EateryTrip::class, ['created_at' => '2026-11-01 10:00:00', 'last_visited_at' => '2026-12-09 10:00:00']);
        $this->create(EateryTrip::class, ['created_at' => '2026-12-09 10:00:00', 'last_visited_at' => '2026-12-09 10:30:00']);

        $stats = $this->stats(EngagementStatsRow::class);

        $this->assertSame('1', $stats['Trips planned']->getValue());
        $this->assertSame('1', $stats['Trips revisited']->getValue());
    }

    /** @return array<string, Stat> */
    protected function stats(string $widget, string $filter = 'mtd'): array
    {
        $instance = Livewire::test($widget)->set('filter', $filter)->instance();

        /** @var array<Stat> $stats */
        $stats = new ReflectionMethod($instance, 'getStats')->invoke($instance);

        return collect($stats)->keyBy(fn (Stat $stat): string => (string) $stat->getLabel())->all();
    }
}
