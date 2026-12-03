<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Tables\Columns;

use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShippedColumnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function aPaidOrderIsNotPrintedYetAndCanBeCancelled(): void
    {
        $this->build(ShopOrder::class)->asPaid()->create();

        $this->list()
            ->assertSee('No, order not printed yet')
            ->assertDontSee('Mark As Shipped')
            ->assertSee('Cancel and Refund Order');
    }

    #[Test]
    public function aReadyOrderCanBeMarkedAsShippedOrCancelled(): void
    {
        $order = $this->build(ShopOrder::class)->asReady()->create();

        $this->list()
            ->assertSee('Mark As Shipped')
            ->assertSee('Cancel and Refund Order')
            ->assertSeeHtml('mountAction(&#039;shipOrder&#039;, {}')
            ->assertSeeHtml('mountAction(&#039;refundOrder&#039;, { cancel: true }')
            ->assertSeeHtml("\\u0022recordKey\\u0022:\\u0022{$order->id}\\u0022");
    }

    #[Test]
    public function aShippedOrderShowsTheShippedDateAndCannotBeCancelled(): void
    {
        $this->build(ShopOrder::class)->asShipped(shippedAt: Carbon::parse('2025-03-05'))->create();

        $this->list()
            ->assertSee('Yes, 5th Mar 25')
            ->assertDontSee('Cancel and Refund Order');
    }

    #[Test]
    public function aCancelledOrderOnlyShowsThatItIsCancelled(): void
    {
        $this->build(ShopOrder::class)->asCancelled()->create();

        $this->list()
            ->assertSee('Order Cancelled')
            ->assertDontSee('Cancel and Refund Order')
            ->assertDontSee('Mark As Shipped');
    }

    #[Test]
    public function theCancelButtonOpensTheRefundModalWithCancelTicked(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();

        $order->payment?->response?->update(['charge_id' => 'ch_123']);

        $this->list()
            ->call('mountAction', 'refundOrder', ['cancel' => true], ['table' => true, 'recordKey' => (string) $order->id])
            ->assertActionMounted(TestAction::make('refundOrder')->table($order))
            ->assertSchemaStateSet(['cancel' => true], 'mountedActionSchema0');
    }

    protected function list(): Testable
    {
        return Livewire::test(ListOrders::class);
    }
}
