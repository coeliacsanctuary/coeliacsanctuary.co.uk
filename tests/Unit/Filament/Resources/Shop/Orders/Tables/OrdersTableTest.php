<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Tables;

use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopShippingAddress;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrdersTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsPaidReadyShippedRefundedAndCancelledOrders(): void
    {
        $orders = collect([
            $this->build(ShopOrder::class)->asPaid()->create(),
            $this->build(ShopOrder::class)->asReady()->create(),
            $this->build(ShopOrder::class)->asShipped()->create(),
            $this->build(ShopOrder::class)->asCancelled()->create(),
        ]);

        Livewire::test(ListOrders::class)->assertCanSeeTableRecords($orders);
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
        $order = $this->build(ShopOrder::class)->{$state}()->create();

        Livewire::test(ListOrders::class)->assertCanNotSeeTableRecords([$order]);
    }

    #[Test]
    public function itDoesNotListDigitalOnlyOrders(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);

        Livewire::test(ListOrders::class)->assertCanNotSeeTableRecords([$order]);
    }

    #[Test]
    public function itShowsTheOrderDetailsInEachColumn(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'ABC123', 'has_digital_items' => true]);

        ShopPayment::query()->where('order_id', $order->id)->update(['total' => 1500, 'fee' => 45, 'payment_type_id' => 1]);

        $this->build(ShopOrderItem::class)->inOrder($order)->createQuietly(['quantity' => 2]);
        $this->build(ShopOrderItem::class)->inOrder($order)->createQuietly(['quantity' => 3]);

        Livewire::test(ListOrders::class)
            ->assertTableColumnStateSet('order_key', 'ABC123', $order)
            ->assertTableColumnStateSet('items_quantity', 5, $order)
            ->assertTableColumnStateSet('payment.total', 1500, $order)
            ->assertTableColumnStateSet('payment.fee', 45, $order)
            ->assertTableColumnStateSet('has_digital_items', true, $order);
    }

    #[Test]
    public function itShowsTheAddressOnSeparateLines(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();

        /** @var ShopShippingAddress $address */
        $address = $order->address;

        $address->update(['line_1' => '1 Test Street', 'town' => 'Crewe']);

        Livewire::test(ListOrders::class)->assertSeeHtml('1 Test Street<br />');
    }

    /** @return array<string, array{string}> */
    public static function searchTerms(): array
    {
        return [
            'order key' => ['order_key'],
            'customer name' => ['customer'],
            'address line 1' => ['line_1'],
            'town' => ['town'],
            'postcode' => ['postcode'],
        ];
    }

    #[Test]
    #[DataProvider('searchTerms')]
    public function itCanBeSearched(string $field): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'FINDME']);
        $other = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'OTHER']);

        /** @var ShopCustomer $customer */
        $customer = $order->customer;
        $customer->update(['name' => 'Searchable Name']);

        /** @var ShopShippingAddress $address */
        $address = $order->address;
        $address->update(['line_1' => 'Searchable Street', 'town' => 'Searchtown', 'postcode' => 'SE1 1AA']);

        $search = match ($field) {
            'order_key' => 'FINDME',
            'customer' => 'Searchable Name',
            'line_1' => 'Searchable Street',
            'town' => 'Searchtown',
            default => 'SE1 1AA',
        };

        Livewire::test(ListOrders::class)
            ->searchTable($search)
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function itCanBeSearchedById(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $other = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'other-order']);

        /** @var ShopCustomer $customer */
        $customer = $other->customer;
        $customer->update(['name' => 'Other Name']);

        /** @var ShopShippingAddress $address */
        $address = $other->address;
        $address->update(['line_1' => 'Other Street', 'town' => 'Othertown', 'postcode' => 'OTHER']);

        Livewire::test(ListOrders::class)
            ->searchTable((string) $order->id)
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$other]);
    }
}
