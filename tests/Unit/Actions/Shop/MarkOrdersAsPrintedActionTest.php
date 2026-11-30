<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use App\Actions\Shop\MarkOrdersAsPrintedAction;
use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MarkOrdersAsPrintedActionTest extends TestCase
{
    #[Test]
    public function itMarksEveryPaidOrderAsReadyWhenPrintingAll(): void
    {
        $first = $this->build(ShopOrder::class)->asPaid()->create();
        $second = $this->build(ShopOrder::class)->asPaid()->create();

        $this->callAction(MarkOrdersAsPrintedAction::class, 'all');

        $this->assertEquals(OrderState::READY, $first->refresh()->state_id);
        $this->assertEquals(OrderState::READY, $second->refresh()->state_id);
    }

    #[Test]
    public function itOnlyMarksTheGivenOrders(): void
    {
        $first = $this->build(ShopOrder::class)->asPaid()->create();
        $second = $this->build(ShopOrder::class)->asPaid()->create();
        $untouched = $this->build(ShopOrder::class)->asPaid()->create();

        $this->callAction(MarkOrdersAsPrintedAction::class, "{$first->id},{$second->id}");

        $this->assertEquals(OrderState::READY, $first->refresh()->state_id);
        $this->assertEquals(OrderState::READY, $second->refresh()->state_id);
        $this->assertEquals(OrderState::PAID, $untouched->refresh()->state_id);
    }

    #[Test]
    public function itDoesNotMarkAShippedOrder(): void
    {
        $shipped = $this->build(ShopOrder::class)->asShipped()->create();

        $this->callAction(MarkOrdersAsPrintedAction::class, (string) $shipped->id);

        $this->assertEquals(OrderState::SHIPPED, $shipped->refresh()->state_id);
    }

    #[Test]
    public function itDoesNotMarkADigitalOnlyOrder(): void
    {
        $digital = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);

        $this->callAction(MarkOrdersAsPrintedAction::class, 'all');

        $this->assertEquals(OrderState::PAID, $digital->refresh()->state_id);
    }
}
