<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use App\Actions\Shop\GetDispatchSlipOrdersAction;
use App\Models\Shop\ShopOrder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GetDispatchSlipOrdersActionTest extends TestCase
{
    #[Test]
    public function itReturnsEveryPaidOrderForAll(): void
    {
        $paid = $this->build(ShopOrder::class)->asPaid()->create();
        $shipped = $this->build(ShopOrder::class)->asShipped()->create();

        $orders = $this->callAction(GetDispatchSlipOrdersAction::class, 'all');

        $this->assertTrue($orders->contains($paid));
        $this->assertFalse($orders->contains($shipped));
    }

    #[Test]
    public function itReturnsTheGivenOrders(): void
    {
        $first = $this->build(ShopOrder::class)->asPaid()->create();
        $second = $this->build(ShopOrder::class)->asShipped()->create();
        $other = $this->build(ShopOrder::class)->asPaid()->create();

        $orders = $this->callAction(GetDispatchSlipOrdersAction::class, "{$first->id},{$second->id}");

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $orders->modelKeys());
        $this->assertFalse($orders->contains($other));
    }

    #[Test]
    public function itExcludesDigitalOnlyOrders(): void
    {
        $digital = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);

        $orders = $this->callAction(GetDispatchSlipOrdersAction::class, (string) $digital->id);

        $this->assertTrue($orders->isEmpty());
    }
}
