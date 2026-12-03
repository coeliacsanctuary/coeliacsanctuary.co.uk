<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\RelationManagers\Shop;

use App\Filament\RelationManagers\Shop\DigitalItemsRelationManager;
use App\Filament\RelationManagers\Shop\RefundsRelationManager;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopPaymentRefund;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReadOnlyRelationManagersTest extends TestCase
{
    protected ShopOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->order = $this->build(ShopOrder::class)->asShipped()->create();
    }

    #[Test]
    public function digitalItemsOnlyShowsTheOrdersDigitalItems(): void
    {
        $own = $this->build(ShopOrderDigitalItem::class)->createQuietly(['order_id' => $this->order->id]);
        $other = $this->build(ShopOrderDigitalItem::class)->createQuietly();

        $this->relationManager(DigitalItemsRelationManager::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function refundsOnlyShowTheOrdersRefunds(): void
    {
        $own = $this->create(ShopPaymentRefund::class, ['order_id' => $this->order->id, 'payment_id' => $this->order->payment?->id, 'amount' => 500]);
        $otherOrder = $this->build(ShopOrder::class)->asShipped()->create();
        $other = $this->create(ShopPaymentRefund::class, ['order_id' => $otherOrder->id, 'payment_id' => $otherOrder->payment?->id]);

        $this->relationManager(RefundsRelationManager::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other])
            ->assertTableColumnStateSet('amount', 500, $own);
    }

    /** @param class-string<RelationManager> $relationManager */
    protected function relationManager(string $relationManager): Testable
    {
        return Livewire::test($relationManager, [
            'ownerRecord' => $this->order,
            'pageClass' => ViewOrder::class,
        ]);
    }
}
