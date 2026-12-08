<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderSources\Tables;

use App\Filament\Resources\Shop\OrderSources\OrderSourceResource;
use App\Filament\Resources\Shop\OrderSources\Pages\ListOrderSources;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopSource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderSourcesTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->travelTo(Carbon::parse('2026-06-15 12:00:00'));
    }

    #[Test]
    public function itHidesOtherAnswersBehindTheOtherRow(): void
    {
        $other = $this->create(ShopSource::class, ['source' => 'Other']);
        $tiktok = $this->create(ShopSource::class, ['source' => 'Other (Tiktok)']);

        $this->attachOrders($tiktok, 2);

        Livewire::test(ListOrderSources::class)
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$tiktok])
            ->assertTableColumnStateSet('orders_count', 2, $other);
    }

    #[Test]
    public function itShowsTheSourcesWithTheMostOrdersFirst(): void
    {
        $least = $this->create(ShopSource::class, ['source' => 'show']);
        $most = $this->create(ShopSource::class, ['source' => 'facebook']);
        $middle = $this->create(ShopSource::class, ['source' => 'google']);

        $this->attachOrders($least, 1);
        $this->attachOrders($most, 3);
        $this->attachOrders($middle, 2);

        Livewire::test(ListOrderSources::class)
            ->assertCanSeeTableRecords([$most, $middle, $least], inOrder: true);
    }

    #[Test]
    public function itCountsOnlyTheOrdersInTheChosenDateRange(): void
    {
        $source = $this->create(ShopSource::class, ['source' => 'facebook']);

        $this->attachOrders($source, 1, Carbon::parse('2026-03-10'));
        $this->attachOrders($source, 2, Carbon::parse('2026-05-10'));

        Livewire::test(ListOrderSources::class)
            ->assertTableColumnStateSet('orders_count', 3, $source)
            ->filterTable('order_date', ['from' => '2026-05-01', 'until' => '2026-05-31'])
            ->assertTableColumnStateSet('orders_count', 2, $source);
    }

    #[Test]
    #[DataProvider('presets')]
    public function choosingAPresetFillsTheDates(string $preset, ?string $from, ?string $until): void
    {
        Livewire::test(ListOrderSources::class)
            ->set('tableDeferredFilters.order_date.from', '2020-01-01')
            ->set('tableDeferredFilters.order_date.until', '2020-01-31')
            ->set('tableDeferredFilters.order_date.period', $preset)
            ->assertSet('tableDeferredFilters.order_date.from', $from)
            ->assertSet('tableDeferredFilters.order_date.until', $until);
    }

    public static function presets(): array
    {
        return [
            'this month' => ['this_month', '2026-06-01', '2026-06-15'],
            'this year' => ['this_year', '2026-01-01', '2026-06-15'],
            'last 12 months' => ['last_12_months', '2025-06-15', '2026-06-15'],
            'all time' => ['all_time', null, null],
        ];
    }

    #[Test]
    public function itLinksEachRowToTheViewPage(): void
    {
        $source = $this->create(ShopSource::class);

        $this->assertSame(
            OrderSourceResource::getUrl('view', ['record' => $source]),
            Livewire::test(ListOrderSources::class)->instance()->getTable()->getRecordUrl($source)
        );
    }

    protected function attachOrders(ShopSource $source, int $count, ?Carbon $paidAt = null): void
    {
        for ($i = 0; $i < $count; $i++) {
            $order = $this->build(ShopOrder::class)->asCompleted()->create();

            $this->build(ShopPayment::class)->forOrder($order)->create(['created_at' => $paidAt ?? now()]);

            $source->orders()->attach($order);
        }
    }
}
