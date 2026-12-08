<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\Widgets;

use App\Filament\Resources\Shop\Products\Widgets\ProductSalesChart;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use Carbon\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class ProductSalesChartTest extends TestCase
{
    protected ShopProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-03 12:00:00'));

        $this->product = $this->create(ShopProduct::class);
    }

    #[Test]
    public function itShowsTheLastSevenDaysByDefault(): void
    {
        $data = $this->chartData();

        $this->assertCount(7, $data['labels']);
        $this->assertSame('27/11', $data['labels'][0]);
        $this->assertSame('03/12', $data['labels'][6]);
    }

    #[Test]
    public function itCountsTheItemsSoldEachDayInPaidReadyAndShippedOrders(): void
    {
        $this->sale('asPaid', '2026-12-03 09:00:00');
        $this->sale('asReady', '2026-12-03 10:00:00');
        $this->sale('asShipped', '2026-12-01 10:00:00');
        $this->sale('asBasket', '2026-12-03 11:00:00');
        $this->sale('asPaid', '2026-12-03 11:00:00', $this->create(ShopProduct::class));

        $data = $this->chartData();

        $this->assertSame(2, $data['datasets'][0]['data'][6]);
        $this->assertSame(1, $data['datasets'][0]['data'][4]);
        $this->assertSame(0, $data['datasets'][0]['data'][5]);
    }

    #[Test]
    public function itCanShowNinetyDays(): void
    {
        $this->assertCount(90, $this->chartData('90')['labels']);
    }

    #[Test]
    public function itDescribesTheLatestDayAndTheTotal(): void
    {
        $this->sale('asPaid', '2026-12-03 09:00:00');
        $this->sale('asPaid', '2026-12-01 09:00:00');

        $widget = Livewire::test(ProductSalesChart::class, ['record' => $this->product])->instance();

        $this->assertSame('Latest: 1 / Total: 2', $widget->getDescription());
    }

    /** @return array{datasets: array<int, array{label: string, data: array<int, int>}>, labels: array<int, string>} */
    protected function chartData(string $filter = '7'): array
    {
        $widget = Livewire::test(ProductSalesChart::class, ['record' => $this->product])
            ->set('filter', $filter)
            ->instance();

        return new ReflectionMethod($widget, 'getData')->invoke($widget);
    }

    protected function sale(string $state, string $at, ?ShopProduct $product = null): void
    {
        $order = $this->build(ShopOrder::class)->{$state}()->create();

        $this->build(ShopOrderItem::class)
            ->inOrder($order)
            ->inProduct($product ?? $this->product)
            ->createQuietly(['created_at' => $at]);
    }
}
