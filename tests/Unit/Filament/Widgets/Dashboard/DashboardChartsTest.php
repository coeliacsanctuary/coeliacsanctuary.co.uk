<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\BasketOrdersChart;
use App\Filament\Widgets\Dashboard\DashboardChart;
use App\Filament\Widgets\Dashboard\IncomeChart;
use App\Filament\Widgets\Dashboard\PaymentProvidersChart;
use App\Filament\Widgets\Dashboard\ProductSalesChart;
use App\Models\Shop\ShopDigitalCard;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopPaymentRefund;
use App\Models\Shop\ShopProduct;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
    }

    #[Test]
    public function basketOrdersSplitsBasketsOrdersAndAbandonedBasketRecoveries(): void
    {
        $this->build(ShopOrder::class)->asBasket()->create();
        $this->build(ShopOrder::class)->asPaid()->create();
        $this->build(ShopOrder::class)->asPaid()->create(['sent_abandoned_basket_email' => true]);

        $data = $this->chartData(BasketOrdersChart::class, ['range' => 'last7']);

        $today = array_key_last($data['labels']);

        $this->assertSame(['Baskets', 'All Orders', 'Orders', 'Orders from abandoned baskets'], array_column($data['datasets'], 'label'));
        $this->assertSame([3.0, 2.0, 1.0, 1.0], array_map(fn (array $dataset): float => $dataset['data'][$today], $data['datasets']));
    }

    #[Test]
    public function incomeIsPaymentsLessRefundsInPounds(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $digital = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);
        $this->build(ShopOrder::class)->asCancelled()->create();

        ShopPayment::query()->where('order_id', $order->id)->update(['total' => 1250]);
        ShopPayment::query()->where('order_id', $digital->id)->update(['total' => 500]);

        $this->build(ShopPaymentRefund::class)->forPayment($order->payment)->create(['order_id' => $order->id, 'amount' => 250]);

        $data = $this->chartData(IncomeChart::class, ['range' => 'last7']);

        $this->assertSame(15.0, $data['datasets'][0]['data'][array_key_last($data['labels'])]);
    }

    #[Test]
    public function incomeDefaultsToThePastYearByMonth(): void
    {
        $data = $this->chartData(IncomeChart::class);

        $this->assertCount(13, $data['labels']);
        $this->assertSame('Dec 25', $data['labels'][0]);
        $this->assertSame('Dec 26', $data['labels'][12]);
    }

    #[Test]
    public function paymentProvidersGroupsOrdersByProviderAndDropsUnusedOnes(): void
    {
        foreach (['stripe', 'Card', 'paypal', 'etsy'] as $provider) {
            $order = $this->build(ShopOrder::class)->asPaid()->create();

            ShopPayment::query()->where('order_id', $order->id)->update(['payment_type_id' => $provider]);
        }

        $data = $this->chartData(PaymentProvidersChart::class, ['range' => 'last7']);

        $today = array_key_last($data['labels']);

        $this->assertSame(['Card', 'PayPal', 'Other'], array_column($data['datasets'], 'label'));
        $this->assertSame([2, 1, 1], array_map(fn (array $dataset): int => $dataset['data'][$today], $data['datasets']));
    }

    #[Test]
    public function productSalesShowsOnlyProductsSoldInTheRange(): void
    {
        $sold = $this->create(ShopProduct::class, ['title' => 'B Product']);
        $alsoSold = $this->create(ShopProduct::class, ['title' => 'A Product']);
        $oldSale = $this->create(ShopProduct::class, ['title' => 'C Product']);

        $this->sale($sold, 3, '2026-12-09 10:00:00');
        $this->sale($alsoSold, 1, '2026-12-08 10:00:00');
        $this->sale($oldSale, 5, '2026-10-01 10:00:00');

        $data = $this->chartData(ProductSalesChart::class, ['range' => 'last7']);

        $this->assertSame(['A Product', 'B Product'], $data['labels']);
        $this->assertSame([1, 3], $data['datasets'][0]['data']);
    }

    #[Test]
    public function productSalesShowsDigitalCardsAsTheirOwnBars(): void
    {
        $this->sale($this->create(ShopProduct::class, ['title' => 'Spanish Travel Card']), 2, '2026-12-09 10:00:00');

        $card = $this->create(ShopDigitalCard::class, ['title' => 'Spanish Travel Card']);
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $basket = $this->build(ShopOrder::class)->asBasket()->create();

        $this->build(ShopOrderDigitalItem::class)->count(3)->inOrder($order)->forCard($card)->createQuietly();
        $this->build(ShopOrderDigitalItem::class)->inOrder($basket)->forCard($card)->createQuietly();

        $data = $this->chartData(ProductSalesChart::class, ['range' => 'last7']);

        $this->assertSame(['Spanish Travel Card', 'Spanish Travel Card (Digital)'], $data['labels']);
        $this->assertSame([2, 3], $data['datasets'][0]['data']);
    }

    #[Test]
    public function aCustomRangeOfAFewDaysIsShownByHour(): void
    {
        $data = $this->chartData(BasketOrdersChart::class, ['range' => 'custom', 'from' => '2026-12-08', 'to' => '2026-12-09']);

        $this->assertCount(48, $data['labels']);
    }

    #[Test]
    public function aCustomRangeOfAFewWeeksIsShownByDay(): void
    {
        $data = $this->chartData(BasketOrdersChart::class, ['range' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-30']);

        $this->assertCount(30, $data['labels']);
        $this->assertSame('01/11', $data['labels'][0]);
    }

    #[Test]
    public function aCustomRangeOfMonthsIsShownByMonth(): void
    {
        $data = $this->chartData(BasketOrdersChart::class, ['range' => 'custom', 'from' => '2026-01-01', 'to' => '2026-11-30']);

        $this->assertCount(11, $data['labels']);
    }

    /**
     * @param  class-string<DashboardChart>  $chart
     * @param  array<string, string>  $filters
     * @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>}
     */
    protected function chartData(string $chart, array $filters = []): array
    {
        $test = Livewire::test($chart);

        if ($filters !== []) {
            $test->set('filters', $filters);
        }

        $widget = $test->instance();

        return new ReflectionMethod($widget, 'getData')->invoke($widget);
    }

    protected function sale(ShopProduct $product, int $quantity, string $at): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();

        $this->build(ShopOrderItem::class)
            ->inOrder($order)
            ->inProduct($product)
            ->createQuietly(['quantity' => $quantity, 'created_at' => $at]);
    }
}
