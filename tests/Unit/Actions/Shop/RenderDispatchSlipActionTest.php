<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use Illuminate\Database\Eloquent\Collection;
use App\Actions\Shop\GetDispatchSlipOrdersAction;
use App\Actions\Shop\RenderDispatchSlipAction;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use Illuminate\View\View;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RenderDispatchSlipActionTest extends TestCase
{
    #[Test]
    public function itRendersTheDispatchSlipAsAPdf(): void
    {
        $pdf = $this->callAction(RenderDispatchSlipAction::class, $this->orders());

        $this->assertStringStartsWith('%PDF', $pdf);
    }

    #[Test]
    public function itPassesTheOrdersAndResendOverridesToTheDispatchSlipView(): void
    {
        $orders = $this->orders();

        $data = [];

        view()->composer('nova.shop-dispatch-slip', function (View $view) use (&$data): void {
            $data = $view->getData();
        });

        $this->callAction(RenderDispatchSlipAction::class, $orders, true, collect([5 => 0]));

        $this->assertSame($orders, $data['orders']);
        $this->assertTrue($data['resend']);
        $this->assertSame([5 => 0], $data['overrides']->all());
    }

    protected function orders(): Collection
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();

        $this->build(ShopOrderItem::class)->inOrder($order)->createQuietly();

        return $this->callAction(GetDispatchSlipOrdersAction::class, (string) $order->id);
    }
}
