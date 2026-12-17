<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Resources\Shop\Products\Pages\ViewProduct;
use App\Filament\Resources\Shop\Products\RelationManagers\CategoriesRelationManager;
use App\Filament\Resources\Shop\Products\RelationManagers\RecentOrdersRelationManager;
use App\Filament\Resources\Shop\Products\RelationManagers\ReviewsRelationManager;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopOrderReview;
use App\Models\Shop\ShopOrderReviewItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReadOnlyRelationManagersTest extends TestCase
{
    protected ShopProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->product = $this->create(ShopProduct::class);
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
        $item = $this->orderItem($this->build(ShopOrder::class)->{$state}()->create());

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
        $item = $this->orderItem($this->build(ShopOrder::class)->{$state}()->create());

        $this->relationManager(RecentOrdersRelationManager::class)->assertCanNotSeeTableRecords([$item]);
    }

    #[Test]
    public function recentOrdersShowsTheOrderCustomerAndVariant(): void
    {
        $customer = $this->create(ShopCustomer::class, ['name' => 'Jane Smith']);
        $order = $this->build(ShopOrder::class)->asPaid($customer)->create(['order_key' => 'ABC123']);
        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->notLive()->create(['title' => 'Large']);
        $item = $this->orderItem($order, $variant);
        $other = $this->orderItem($order, product: $this->create(ShopProduct::class));

        $this->relationManager(RecentOrdersRelationManager::class)
            ->assertCanNotSeeTableRecords([$other])
            ->assertTableColumnStateSet('order.order_key', 'ABC123', $item)
            ->assertTableColumnStateSet('order.customer.name', 'Jane Smith', $item)
            ->assertTableColumnStateSet('variant.title', 'Large', $item);
    }

    #[Test]
    public function reviewsShowTheProductsRatingInTheOrderReviewStyle(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create(['order_key' => 'ABC123']);
        $review = $this->create(ShopOrderReview::class, ['order_id' => $order->id, 'name' => 'Jane']);
        $item = $this->create(ShopOrderReviewItem::class, [
            'review_id' => $review->id,
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'rating' => 5,
            'review' => 'Great card',
        ]);
        $other = $this->create(ShopOrderReviewItem::class, ['review_id' => $review->id, 'order_id' => $order->id]);

        $this->relationManager(ReviewsRelationManager::class)
            ->assertCanSeeTableRecords([$item])
            ->assertCanNotSeeTableRecords([$other])
            ->assertSee('Jane')
            ->assertSee('ABC123')
            ->assertSee('5 stars')
            ->assertSeeHtml('text-green-700')
            ->assertSee('Great card');
    }

    #[Test]
    public function categoriesShowsTheProductsCategories(): void
    {
        $mine = $this->create(ShopCategory::class);
        $theirs = $this->create(ShopCategory::class);

        $this->product->categories()->attach($mine);

        $this->relationManager(CategoriesRelationManager::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
    }

    protected function orderItem(ShopOrder $order, ?ShopProductVariant $variant = null, ?ShopProduct $product = null): ShopOrderItem
    {
        $product ??= $this->product;
        $variant ??= $this->build(ShopProductVariant::class)->belongsToProduct($product)->create();

        return $this->build(ShopOrderItem::class)->inOrder($order)->inProduct($product)->inVariant($variant)->createQuietly();
    }

    /** @param class-string<RelationManager> $relationManager */
    protected function relationManager(string $relationManager): Testable
    {
        return Livewire::test($relationManager, [
            'ownerRecord' => $this->product,
            'pageClass' => ViewProduct::class,
        ]);
    }
}
