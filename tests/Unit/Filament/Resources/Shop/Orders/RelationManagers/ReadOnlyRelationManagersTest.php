<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\RelationManagers;

use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Filament\Resources\Shop\Orders\RelationManagers\DigitalItemsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\RefundsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\SourcesRelationManager;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderReview;
use App\Models\Shop\ShopOrderReviewItem;
use App\Models\Shop\ShopPaymentRefund;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopSource;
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
    public function reviewsShowEachReviewedProductWithItsRating(): void
    {
        $review = $this->create(ShopOrderReview::class, ['order_id' => $this->order->id, 'name' => 'Jane']);
        $product = $this->create(ShopProduct::class, ['title' => 'Travel Card']);

        $this->create(ShopOrderReviewItem::class, [
            'review_id' => $review->id,
            'order_id' => $this->order->id,
            'product_id' => $product->id,
            'rating' => 5,
            'review' => 'Great card',
        ]);

        $this->relationManager(ReviewsRelationManager::class)
            ->assertCanSeeTableRecords([$review])
            ->assertSee('Jane')
            ->assertSee('Travel Card')
            ->assertSee('5 stars')
            ->assertSeeHtml('text-green-700')
            ->assertSee('Great card');
    }

    #[Test]
    public function sourcesShowWhereTheCustomerFoundUs(): void
    {
        $source = $this->create(ShopSource::class, ['source' => 'Facebook']);
        $other = $this->create(ShopSource::class, ['source' => 'Google']);

        $this->order->sources()->attach($source);

        $this->relationManager(SourcesRelationManager::class)
            ->assertCanSeeTableRecords([$source])
            ->assertCanNotSeeTableRecords([$other])
            ->assertTableColumnStateSet('orders_count', 1, $source);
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
