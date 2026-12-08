<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Baskets\Actions;

use App\Actions\Shop\CloseBasketAction;
use App\Filament\Resources\Shop\Baskets\Pages\ListBaskets;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPostageCountry;
use App\Models\User;
use Database\Factories\ShopOrderFactory;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CloseBasketActionTest extends TestCase
{
    protected ShopPostageCountry $country;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->country = $this->create(ShopPostageCountry::class);

        Bus::fake();
    }

    #[Test]
    public function itIsVisibleForABasket(): void
    {
        $basket = $this->order($this->build(ShopOrder::class)->asBasket());

        Livewire::test(ListBaskets::class)->assertActionVisible(TestAction::make('closeBasket')->table($basket));
    }

    #[Test]
    public function itIsHiddenForAPendingOrder(): void
    {
        $pending = $this->order($this->build(ShopOrder::class)->asPending());

        Livewire::test(ListBaskets::class)->assertActionHidden(TestAction::make('closeBasket')->table($pending));
    }

    #[Test]
    public function itIsHiddenForAnExpiredBasket(): void
    {
        $expired = $this->order($this->build(ShopOrder::class)->asExpired());

        Livewire::test(ListBaskets::class)->assertActionHidden(TestAction::make('closeBasket')->table($expired));
    }

    #[Test]
    public function itConfirmsBeforeRunning(): void
    {
        $basket = $this->order($this->build(ShopOrder::class)->asBasket());

        Livewire::test(ListBaskets::class)->assertActionExists(
            TestAction::make('closeBasket')->table($basket),
            fn (Action $action): bool => $action->isConfirmationRequired(),
        );
    }

    #[Test]
    public function itQueuesTheBasketToBeClosed(): void
    {
        $basket = $this->order($this->build(ShopOrder::class)->asBasket());

        Livewire::test(ListBaskets::class)
            ->callAction(TestAction::make('closeBasket')->table($basket))
            ->assertNotified();

        Bus::assertDispatchedTimes(CallQueuedClosure::class, 1);

        $this->expectAction(CloseBasketAction::class, [fn (ShopOrder $order): bool => $order->is($basket)]);

        $job = Bus::dispatched(CallQueuedClosure::class)->last();

        app()->call($job->handle(...));
    }

    #[Test]
    public function itQueuesOnlyTheSelectedBasketsInBulk(): void
    {
        $first = $this->order($this->build(ShopOrder::class)->asBasket());
        $second = $this->order($this->build(ShopOrder::class)->asBasket());
        $expired = $this->order($this->build(ShopOrder::class)->asExpired());

        Livewire::test(ListBaskets::class)
            ->selectTableRecords([$first, $second, $expired])
            ->callAction(TestAction::make('closeBasket')->table()->bulk())
            ->assertNotified();

        Bus::assertDispatchedTimes(CallQueuedClosure::class, 2);
    }

    protected function order(ShopOrderFactory $factory): ShopOrder
    {
        return $factory->create(['postage_country_id' => $this->country->id]);
    }
}
