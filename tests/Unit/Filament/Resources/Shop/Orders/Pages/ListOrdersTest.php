<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Pages;

use App\Actions\Shop\ResetOrderPrintStatusAction;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListOrdersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function resetPrintStatusAsksForConfirmation(): void
    {
        Livewire::test(ListOrders::class)->assertActionExists(
            'resetPrintStatus',
            fn (Action $action): bool => $action->isConfirmationRequired() && $action->getModalDescription() === 'Are you sure you want to reset the print status?',
        );
    }

    #[Test]
    public function resetPrintStatusCallsTheResetAction(): void
    {
        $this->expectAction(ResetOrderPrintStatusAction::class);

        Livewire::test(ListOrders::class)
            ->callAction('resetPrintStatus')
            ->assertNotified()
            ->assertDispatched('orders-updated');
    }

    #[Test]
    public function printAllOrdersOpensTheDispatchSlipForAllOrdersInANewTab(): void
    {
        Livewire::test(ListOrders::class)->assertActionExists(
            'printAllOrders',
            fn (Action $action): bool => $action->getUrl() === OrderResource::getUrl('dispatch-slip', ['ids' => 'all']) && $action->shouldOpenUrlInNewTab(),
        );
    }

    #[Test]
    public function theNavigationBadgeCountsPaidAndReadyOrders(): void
    {
        $this->build(ShopOrder::class)->asPaid()->create();
        $this->build(ShopOrder::class)->asReady()->create();
        $this->build(ShopOrder::class)->asShipped()->create();

        $this->assertSame('2', OrderResource::getNavigationBadge());
        $this->assertSame('danger', OrderResource::getNavigationBadgeColor());
    }

    #[Test]
    public function theNavigationBadgeIsHiddenWithNoOrdersToProcess(): void
    {
        $this->build(ShopOrder::class)->asShipped()->create();

        $this->assertNull(OrderResource::getNavigationBadge());
    }
}
