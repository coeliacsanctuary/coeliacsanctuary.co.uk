<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Actions;

use App\Actions\Shop\RefundOrderAction;
use App\DataObjects\Shop\RefundOrderDto;
use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopProduct;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RefundOrderActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itIsAvailableOnEveryListedOrder(): void
    {
        $shipped = $this->build(ShopOrder::class)->asShipped()->create();

        Livewire::test(ListOrders::class)->assertActionVisible(TestAction::make('refundOrder')->table($shipped));
    }

    #[Test]
    public function itDefaultsToAFullRefundWithoutCancelling(): void
    {
        $order = $this->order(total: 1250);

        $this->mounted($order)->assertSchemaStateSet([
            'refund_type' => 'full',
            'amount' => '12.50',
            'cancel' => false,
            'notify' => false,
        ], 'mountedActionSchema0');
    }

    #[Test]
    public function choosingARefundTypeFillsInTheAmount(): void
    {
        $order = $this->order(total: 1250, subtotal: 1000, postage: 250);

        $product = $this->create(ShopProduct::class);
        $product->addMedia(UploadedFile::fake()->image('product.jpg'))->toMediaCollection('primary');

        $this->build(ShopOrderItem::class)->inOrder($order)->inProduct($product)->createQuietly(['product_price' => 300, 'quantity' => 2]);
        $this->build(ShopOrderDigitalItem::class)->createQuietly(['order_id' => $order->id, 'digital_card_price' => 400]);

        $this->mounted($order->refresh())
            ->fillForm(['refund_type' => 'no_postage'])
            ->assertSchemaStateSet(['amount' => '10.00'], 'mountedActionSchema0')
            ->fillForm(['refund_type' => 'physical'])
            ->assertSchemaStateSet(['amount' => '6.00'], 'mountedActionSchema0')
            ->fillForm(['refund_type' => 'physical_plus_postage'])
            ->assertSchemaStateSet(['amount' => '8.50'], 'mountedActionSchema0')
            ->fillForm(['refund_type' => 'custom'])
            ->assertSchemaStateSet(['amount' => 0], 'mountedActionSchema0');
    }

    #[Test]
    public function thePhysicalOptionsOnlyShowWhenTheOrderHasDigitalItems(): void
    {
        $order = $this->order();

        $this->mounted($order)
            ->assertSchemaComponentExists('refund_type', 'mountedActionSchema0', fn ($select): bool => array_keys($select->getOptions()) === ['full', 'no_postage', 'custom']);
    }

    #[Test]
    public function cancellingClearsAndLocksNotifyAndHidesTheReason(): void
    {
        $order = $this->order();

        $this->mounted($order)
            ->fillForm(['notify' => true])
            ->fillForm(['cancel' => true])
            ->assertSchemaStateSet(['notify' => false], 'mountedActionSchema0')
            ->assertFormFieldDisabled('notify', 'mountedActionSchema0')
            ->assertFormFieldHidden('reason', 'mountedActionSchema0');
    }

    #[Test]
    public function theReasonIsLockedUntilTheCustomerIsBeingNotified(): void
    {
        $order = $this->order();

        $this->mounted($order)
            ->assertFormFieldDisabled('reason', 'mountedActionSchema0')
            ->fillForm(['notify' => true])
            ->assertFormFieldEnabled('reason', 'mountedActionSchema0');
    }

    #[Test]
    public function cancelOrderIsLockedOnAShippedOrder(): void
    {
        $order = $this->order(state: 'asShipped');

        $this->mounted($order)->assertFormFieldDisabled('cancel', 'mountedActionSchema0');
    }

    #[Test]
    public function anOrderWithoutAStripeChargeOnlyLogsARefundWithADate(): void
    {
        $order = $this->order();

        $order->payment?->response?->update(['charge_id' => null]);

        $this->mounted($order->refresh())
            ->assertFormFieldExists('created_at', 'mountedActionSchema0')
            ->assertFormFieldDoesNotExist('cancel', 'mountedActionSchema0');
    }

    #[Test]
    public function itRefundsTheOrder(): void
    {
        $order = $this->order(total: 1250);

        $this->expectAction(RefundOrderAction::class, [
            fn (ShopOrder $argument, RefundOrderDto $dto): bool => $argument->is($order)
                && $dto->amount === 500
                && $dto->note === 'Damaged'
                && $dto->cancelOrder === true
                && $dto->notifyCustomer === false
                && $dto->reason === null,
        ]);

        $this->mounted($order)
            ->fillForm(['refund_type' => 'custom', 'amount' => '5.00', 'note' => 'Damaged', 'cancel' => true])
            ->callMountedAction()
            ->assertNotified()
            ->assertDispatched('orders-updated');
    }

    #[Test]
    public function itNeverCancelsAShippedOrder(): void
    {
        $order = $this->order(state: 'asShipped');

        $this->expectAction(RefundOrderAction::class, [fn (ShopOrder $argument, RefundOrderDto $dto): bool => $dto->cancelOrder === false]);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->mountAction('refundOrder', ['cancel' => true])
            ->callMountedAction();
    }

    protected function order(int $total = 200, int $subtotal = 100, int $postage = 100, string $state = 'asPaid'): ShopOrder
    {
        $order = $this->build(ShopOrder::class)->{$state}()->create();

        ShopPayment::query()->where('order_id', $order->id)->update(['total' => $total, 'subtotal' => $subtotal, 'postage' => $postage]);

        return $order->refresh();
    }

    protected function mounted(ShopOrder $order): Testable
    {
        return Livewire::test(ViewOrder::class, ['record' => $order->id])->mountAction('refundOrder');
    }
}
