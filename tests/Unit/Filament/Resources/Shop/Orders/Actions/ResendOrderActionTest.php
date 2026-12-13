<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Actions;

use App\Actions\Shop\ResendOrderAction;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResendOrderActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itIsEnabledForAShippedOrder(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->id])->assertActionEnabled('resendOrder');
    }

    #[Test]
    public function itIsDisabledForAnOrderThatHasNotShipped(): void
    {
        $order = $this->build(ShopOrder::class)->asReady()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->id])->assertActionDisabled('resendOrder');
    }

    #[Test]
    public function eachItemDefaultsToItsOrderedQuantity(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $item = $this->item($order, 3);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->mountAction('resendOrder')
            ->assertSchemaStateSet(["quantities.{$item->id}" => 3], 'mountedActionSchema0');
    }

    #[Test]
    public function theGenerateDispatchSlipButtonOpensTheResendSlipWithTheChosenQuantities(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $item = $this->item($order, 3);

        $expected = OrderResource::getUrl('dispatch-slip', [
            'ids' => $order->id,
            'resend' => 'true',
            'options' => json_encode([$item->id => 1]),
        ]);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->mountAction('resendOrder')
            ->fillForm(["quantities.{$item->id}" => 1])
            ->assertActionExists(TestAction::make('generateDispatchSlip')->schemaComponent('generateDispatchSlipActions', 'mountedActionSchema0'), fn (Action $action): bool => $action->getUrl() === $expected && $action->shouldOpenUrlInNewTab());
    }

    #[Test]
    public function itResendsTheOrderWithTheChosenQuantities(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $first = $this->item($order, 3);
        $second = $this->item($order, 2);

        $this->expectAction(ResendOrderAction::class, [
            fn (ShopOrder $argument, Collection $overrides): bool => $argument->is($order) && $overrides->all() === [$first->id => 1, $second->id => 0],
        ]);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction('resendOrder', ['quantities' => [$first->id => 1, $second->id => 0]])
            ->assertNotified()
            ->assertDispatched('orders-updated');
    }

    protected function item(ShopOrder $order, int $quantity): ShopOrderItem
    {
        $product = $this->create(ShopProduct::class);
        $product->addMedia(UploadedFile::fake()->image('product.jpg'))->toMediaCollection('primary');

        return $this->build(ShopOrderItem::class)->inOrder($order)->inProduct($product)->createQuietly(['quantity' => $quantity]);
    }
}
