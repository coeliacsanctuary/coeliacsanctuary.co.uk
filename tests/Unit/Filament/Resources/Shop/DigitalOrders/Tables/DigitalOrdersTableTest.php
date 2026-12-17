<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalOrders\Tables;

use App\Filament\Resources\Shop\DigitalOrders\Pages\ListDigitalOrders;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopPayment;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DigitalOrdersTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsPaidReadyShippedAndCancelledDigitalOrders(): void
    {
        $orders = collect([
            $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]),
            $this->build(ShopOrder::class)->asReady()->create(['is_digital_only' => true]),
            $this->build(ShopOrder::class)->asShipped()->create(['is_digital_only' => true]),
            $this->build(ShopOrder::class)->asCancelled()->create(['is_digital_only' => true]),
        ]);

        Livewire::test(ListDigitalOrders::class)->assertCanSeeTableRecords($orders);
    }

    /** @return array<string, array{string}> */
    public static function hiddenStates(): array
    {
        return [
            'basket' => ['asBasket'],
            'pending' => ['asPending'],
            'expired' => ['asExpired'],
        ];
    }

    #[Test]
    #[DataProvider('hiddenStates')]
    public function itDoesNotListBasketsPendingOrExpiredOrders(string $state): void
    {
        $order = $this->build(ShopOrder::class)->{$state}()->create(['is_digital_only' => true]);

        Livewire::test(ListDigitalOrders::class)->assertCanNotSeeTableRecords([$order]);
    }

    #[Test]
    public function itDoesNotListPhysicalOrders(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();

        Livewire::test(ListDigitalOrders::class)->assertCanNotSeeTableRecords([$order]);
    }

    #[Test]
    public function itShowsTheOrderDetailsInEachColumn(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'ABC123', 'is_digital_only' => true]);

        ShopPayment::query()->where('order_id', $order->id)->update(['total' => 1500, 'fee' => 45, 'payment_type_id' => 1]);

        $this->build(ShopOrderDigitalItem::class)->createQuietly(['order_id' => $order->id]);
        $this->build(ShopOrderDigitalItem::class)->createQuietly(['order_id' => $order->id]);

        Livewire::test(ListDigitalOrders::class)
            ->assertTableColumnStateSet('order_key', 'ABC123', $order)
            ->assertTableColumnStateSet('digital_items_count', 2, $order)
            ->assertTableColumnStateSet('payment.total', 1500, $order)
            ->assertTableColumnStateSet('payment.fee', 45, $order);
    }

    /** @return array<string, array{string}> */
    public static function searchTerms(): array
    {
        return [
            'order key' => ['order_key'],
            'customer name' => ['customer'],
        ];
    }

    #[Test]
    #[DataProvider('searchTerms')]
    public function itCanBeSearched(string $field): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'FINDME', 'is_digital_only' => true]);
        $other = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'OTHER', 'is_digital_only' => true]);

        /** @var ShopCustomer $customer */
        $customer = $order->customer;
        $customer->update(['name' => 'Searchable Name']);

        $search = match ($field) {
            'order_key' => 'FINDME',
            default => 'Searchable Name',
        };

        Livewire::test(ListDigitalOrders::class)
            ->searchTable($search)
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function itCanBeSearchedById(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);
        $other = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true, 'order_key' => 'other-order']);

        Livewire::test(ListDigitalOrders::class)
            ->searchTable((string) $order->id)
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$other]);
    }
}
