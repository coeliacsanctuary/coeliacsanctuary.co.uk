<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets;

use App\Filament\Widgets\ShopIncomeStat;
use App\Filament\Widgets\ShopSalesStat;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPayment;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShopStatsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function salesCountsPaidReadyAndShippedPhysicalOrders(): void
    {
        $this->build(ShopOrder::class)->asPaid()->create();
        $this->build(ShopOrder::class)->asReady()->create();
        $this->build(ShopOrder::class)->asShipped()->create();
        $this->build(ShopOrder::class)->asBasket()->create();
        $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);

        $widget = Livewire::test(ShopSalesStat::class)->assertSee('Total Sales Over Time Period');

        $this->assertMatchesRegularExpression('/stat-value">\\s*3\\s*</', $widget->html());
    }

    #[Test]
    public function salesCountsOnlyDigitalOrdersWhenDigitalOnly(): void
    {
        $this->build(ShopOrder::class)->asPaid()->create();
        $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);
        $this->build(ShopOrder::class)->asShipped()->create(['is_digital_only' => true]);
        $this->build(ShopOrder::class)->asBasket()->create(['is_digital_only' => true]);

        $widget = Livewire::test(ShopSalesStat::class, ['digitalOnly' => true]);

        $this->assertMatchesRegularExpression('/stat-value">\\s*2\\s*</', $widget->html());
    }

    #[Test]
    public function salesDoesNotShareItsCacheBetweenPhysicalAndDigital(): void
    {
        $this->build(ShopOrder::class)->asPaid()->create();
        $this->build(ShopOrder::class)->asPaid()->create();
        $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);

        $physical = Livewire::test(ShopSalesStat::class);
        $digital = Livewire::test(ShopSalesStat::class, ['digitalOnly' => true]);

        $this->assertMatchesRegularExpression('/stat-value">\\s*2\\s*</', $physical->html());
        $this->assertMatchesRegularExpression('/stat-value">\\s*1\\s*</', $digital->html());
    }

    #[Test]
    public function salesOffersNovasRanges(): void
    {
        Livewire::test(ShopSalesStat::class)
            ->assertSee(['7 Days', '14 Days', '30 Days', '60 Days', '90 Days']);
    }

    #[Test]
    public function incomeSumsThePaymentTotalsInPounds(): void
    {
        $first = $this->build(ShopOrder::class)->asPaid()->create();
        $second = $this->build(ShopOrder::class)->asShipped()->create();

        ShopPayment::query()->where('order_id', $first->id)->update(['total' => 1250]);
        ShopPayment::query()->where('order_id', $second->id)->update(['total' => 750]);

        Livewire::test(ShopIncomeStat::class)
            ->assertSee('Total Income Over Time Period')
            ->assertSee('£20.00')
            ->assertSee('Including Postage');
    }

    #[Test]
    public function incomeSumsOnlyDigitalOrdersWhenDigitalOnly(): void
    {
        $physical = $this->build(ShopOrder::class)->asPaid()->create();
        $digital = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);

        ShopPayment::query()->where('order_id', $physical->id)->update(['total' => 1250]);
        ShopPayment::query()->where('order_id', $digital->id)->update(['total' => 499]);

        Livewire::test(ShopIncomeStat::class, ['digitalOnly' => true])
            ->assertSee('£4.99')
            ->assertDontSee('£12.50');
    }

    #[Test]
    public function incomeDoesNotShareItsCacheBetweenPhysicalAndDigital(): void
    {
        $physical = $this->build(ShopOrder::class)->asPaid()->create();
        $digital = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);

        ShopPayment::query()->where('order_id', $physical->id)->update(['total' => 1250]);
        ShopPayment::query()->where('order_id', $digital->id)->update(['total' => 499]);

        Livewire::test(ShopIncomeStat::class)->assertSee('£12.50');

        Livewire::test(ShopIncomeStat::class, ['digitalOnly' => true])->assertSee('£4.99');
    }

    #[Test]
    public function incomeOffersMonthToDate(): void
    {
        Livewire::test(ShopIncomeStat::class)
            ->assertSee(['7 Days', '14 Days', 'Month To Date', '30 Days', '60 Days', '90 Days'])
            ->set('filter', 'mtd')
            ->assertOk();
    }
}
