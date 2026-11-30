<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use App\Actions\Shop\ResetOrderPrintStatusAction;
use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResetOrderPrintStatusActionTest extends TestCase
{
    #[Test]
    public function itSetsReadyOrdersBackToPaid(): void
    {
        $order = $this->build(ShopOrder::class)->asReady()->create();

        $this->callAction(ResetOrderPrintStatusAction::class);

        $this->assertEquals(OrderState::PAID, $order->refresh()->state_id);
    }

    #[Test]
    public function itDoesNotTouchOrdersInOtherStates(): void
    {
        $shipped = $this->build(ShopOrder::class)->asShipped()->create();

        $this->callAction(ResetOrderPrintStatusAction::class);

        $this->assertEquals(OrderState::SHIPPED, $shipped->refresh()->state_id);
    }
}
