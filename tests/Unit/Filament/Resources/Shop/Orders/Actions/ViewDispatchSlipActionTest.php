<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Actions;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewDispatchSlipActionTest extends TestCase
{
    #[Test]
    public function itOpensTheOrdersDispatchSlipInANewTab(): void
    {
        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $order = $this->build(ShopOrder::class)->asPaid()->create();

        Livewire::test(ListOrders::class)->assertActionExists(
            TestAction::make('viewDispatchSlip')->table($order),
            fn (Action $action): bool => $action->getUrl() === OrderResource::getUrl('dispatch-slip', ['ids' => $order->id]) && $action->shouldOpenUrlInNewTab(),
        );
    }
}
