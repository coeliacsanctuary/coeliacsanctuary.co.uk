<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Widgets;

use App\Filament\Resources\Shop\Orders\Widgets\OrderIncomeStat;
use App\Filament\Resources\Shop\Orders\Widgets\OrderSalesStat;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPayment;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderStatsTest extends TestCase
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

        $widget = Livewire::test(OrderSalesStat::class)->assertSee('Total Sales Over Time Period');

        $this->assertMatchesRegularExpression('/stat-value">\\s*3\\s*</', $widget->html());
    }

    #[Test]
    public function salesOffersNovasRanges(): void
    {
        Livewire::test(OrderSalesStat::class)
            ->assertSee(['7 Days', '14 Days', '30 Days', '60 Days', '90 Days']);
    }

    #[Test]
    public function incomeSumsThePaymentTotalsInPounds(): void
    {
        $first = $this->build(ShopOrder::class)->asPaid()->create();
        $second = $this->build(ShopOrder::class)->asShipped()->create();

        ShopPayment::query()->where('order_id', $first->id)->update(['total' => 1250]);
        ShopPayment::query()->where('order_id', $second->id)->update(['total' => 750]);

        Livewire::test(OrderIncomeStat::class)
            ->assertSee('Total Income Over Time Period')
            ->assertSee('£20.00')
            ->assertSee('Including Postage');
    }

    #[Test]
    public function incomeOffersMonthToDate(): void
    {
        Livewire::test(OrderIncomeStat::class)
            ->assertSee(['7 Days', '14 Days', 'Month To Date', '30 Days', '60 Days', '90 Days'])
            ->set('filter', 'mtd')
            ->assertOk();
    }
}
