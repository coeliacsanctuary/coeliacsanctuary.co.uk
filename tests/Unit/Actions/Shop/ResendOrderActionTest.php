<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use App\Actions\Shop\ResendOrderAction;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProductVariant;
use App\Notifications\Shop\OrderResentNotification;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResendOrderActionTest extends TestCase
{
    protected ShopOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->order = $this->build(ShopOrder::class)->asShipped()->create();
    }

    #[Test]
    public function itTakesTheResentQuantitiesOutOfStock(): void
    {
        $variant = $this->create(ShopProductVariant::class, ['quantity' => 10]);
        $item = $this->build(ShopOrderItem::class)->inOrder($this->order)->inVariant($variant)->createQuietly(['quantity' => 3]);

        $this->callAction(ResendOrderAction::class, $this->order, collect([$item->id => 2]));

        $this->assertSame(8, $variant->refresh()->quantity);
    }

    #[Test]
    public function itLeavesStockAloneForItemsNotBeingResent(): void
    {
        $variant = $this->create(ShopProductVariant::class, ['quantity' => 10]);
        $item = $this->build(ShopOrderItem::class)->inOrder($this->order)->inVariant($variant)->createQuietly(['quantity' => 3]);

        $this->callAction(ResendOrderAction::class, $this->order, collect([$item->id => 0]));

        $this->assertSame(10, $variant->refresh()->quantity);
    }

    #[Test]
    public function itNotifiesTheCustomer(): void
    {
        $this->callAction(ResendOrderAction::class, $this->order, collect());

        /** @var ShopCustomer $customer */
        $customer = $this->order->customer;

        Notification::assertSentTo($customer, OrderResentNotification::class);
    }
}
