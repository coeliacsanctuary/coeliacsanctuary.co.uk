<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Actions;

use App\Actions\Shop\ShipOrderAction;
use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShipOrderActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        Bus::fake();
    }

    #[Test]
    public function itIsEnabledForAReadyOrder(): void
    {
        $order = $this->build(ShopOrder::class)->asReady()->create();

        Livewire::test(ListOrders::class)->assertActionEnabled(TestAction::make('shipOrder')->table($order));
    }

    #[Test]
    public function itIsDisabledForAPaidOrder(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();

        Livewire::test(ListOrders::class)->assertActionDisabled(TestAction::make('shipOrder')->table($order));
    }

    #[Test]
    public function itIsDisabledForAShippedOrder(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();

        Livewire::test(ListOrders::class)->assertActionDisabled(TestAction::make('shipOrder')->table($order));
    }

    #[Test]
    public function itQueuesTheOrderToBeShippedFromTheList(): void
    {
        $order = $this->build(ShopOrder::class)->asReady()->create();

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('shipOrder')->table($order))
            ->assertNotified()
            ->assertDispatched('orders-updated');

        $this->runQueuedShipFor($order);
    }

    #[Test]
    public function itQueuesTheOrderToBeShippedFromTheOrderPage(): void
    {
        $order = $this->build(ShopOrder::class)->asReady()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction('shipOrder')
            ->assertNotified();

        $this->runQueuedShipFor($order);
    }

    protected function runQueuedShipFor(ShopOrder $order): void
    {
        Bus::assertDispatchedTimes(CallQueuedClosure::class, 1);

        $this->expectAction(ShipOrderAction::class, [fn (ShopOrder $argument): bool => $argument->is($order)]);

        $job = Bus::dispatched(CallQueuedClosure::class)->last();

        app()->call($job->handle(...));
    }
}
