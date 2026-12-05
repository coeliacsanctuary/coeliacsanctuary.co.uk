<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalCards\RelationManagers;

use App\Filament\Resources\Shop\DigitalCards\Pages\ViewDigitalCard;
use App\Filament\Resources\Shop\DigitalCards\RelationManagers\RecentOrdersRelationManager;
use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Products\RelationManagers\ReviewsRelationManager;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopDigitalCard;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderReview;
use App\Models\Shop\ShopOrderReviewItem;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Bus;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReadOnlyRelationManagersTest extends TestCase
{
    protected ShopDigitalCard $card;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Bus::fake();

        $this->actingAs($this->create(User::class));

        $this->card = $this->create(ShopDigitalCard::class);
    }

    /** @return array<string, array{string}> */
    public static function soldStates(): array
    {
        return [
            'paid' => ['asPaid'],
            'ready' => ['asReady'],
            'shipped' => ['asShipped'],
        ];
    }

    #[Test]
    #[DataProvider('soldStates')]
    public function recentOrdersShowsItemsFromSoldOrders(string $state): void
    {
        $item = $this->digitalItem($this->build(ShopOrder::class)->{$state}()->create());

        $this->relationManager(RecentOrdersRelationManager::class)->assertCanSeeTableRecords([$item]);
    }

    /** @return array<string, array{string}> */
    public static function unsoldStates(): array
    {
        return [
            'basket' => ['asBasket'],
            'pending' => ['asPending'],
            'cancelled' => ['asCancelled'],
        ];
    }

    #[Test]
    #[DataProvider('unsoldStates')]
    public function recentOrdersDoesNotShowItemsFromUnsoldOrders(string $state): void
    {
        $item = $this->digitalItem($this->build(ShopOrder::class)->{$state}()->create());

        $this->relationManager(RecentOrdersRelationManager::class)->assertCanNotSeeTableRecords([$item]);
    }

    #[Test]
    public function recentOrdersShowsTheOrderAndCustomerForThisCardOnly(): void
    {
        $customer = $this->create(ShopCustomer::class, ['name' => 'Jane Smith']);
        $order = $this->build(ShopOrder::class)->asPaid($customer)->create(['order_key' => 'ABC123', 'is_digital_only' => true]);
        $item = $this->digitalItem($order);
        $other = $this->build(ShopOrderDigitalItem::class)->inOrder($order)->createQuietly();

        $this->relationManager(RecentOrdersRelationManager::class)
            ->assertCanNotSeeTableRecords([$other])
            ->assertTableColumnStateSet('order.order_key', 'ABC123', $item)
            ->assertTableColumnStateSet('order.customer.name', 'Jane Smith', $item);
    }

    #[Test]
    public function recentOrdersLinksDigitalOnlyOrdersToTheDigitalOrderPage(): void
    {
        $digital = $this->digitalItem($this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]));
        $physical = $this->digitalItem($this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => false]));

        $this->relationManager(RecentOrdersRelationManager::class)
            ->assertTableColumnExists('order.order_key', fn (TextColumn $column): bool => $column->getUrl() === DigitalOrderResource::getUrl('view', ['record' => $digital->order]), $digital)
            ->assertTableColumnExists('order.order_key', fn (TextColumn $column): bool => $column->getUrl() === OrderResource::getUrl('view', ['record' => $physical->order]), $physical);
    }

    #[Test]
    public function reviewsShowTheReviewsForThisCard(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $review = $this->create(ShopOrderReview::class, ['order_id' => $order->id, 'name' => 'Jane']);
        $item = $this->create(ShopOrderReviewItem::class, [
            'review_id' => $review->id,
            'order_id' => $order->id,
            'product_type' => ShopDigitalCard::class,
            'product_id' => $this->card->id,
            'review' => 'Great card',
        ]);
        $other = $this->create(ShopOrderReviewItem::class, ['review_id' => $review->id, 'order_id' => $order->id]);

        $this->relationManager(ReviewsRelationManager::class)
            ->assertCanSeeTableRecords([$item])
            ->assertCanNotSeeTableRecords([$other])
            ->assertSee('Great card');
    }

    protected function digitalItem(ShopOrder $order): ShopOrderDigitalItem
    {
        return $this->build(ShopOrderDigitalItem::class)->inOrder($order)->forCard($this->card)->createQuietly();
    }

    /** @param  class-string<RelationManager>  $relationManager */
    protected function relationManager(string $relationManager): Testable
    {
        return Livewire::test($relationManager, [
            'ownerRecord' => $this->card,
            'pageClass' => ViewDigitalCard::class,
        ]);
    }
}
