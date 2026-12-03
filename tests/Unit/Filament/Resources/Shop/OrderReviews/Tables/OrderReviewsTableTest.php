<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderReviews\Tables;

use App\Filament\Resources\Shop\OrderReviews\Pages\ListOrderReviews;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderReview;
use App\Models\Shop\ShopOrderReviewItem;
use App\Models\Shop\ShopProduct;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderReviewsTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itShowsTheNewestReviewsFirst(): void
    {
        $oldest = $this->create(ShopOrderReview::class, ['created_at' => now()->subDays(2)]);
        $middle = $this->create(ShopOrderReview::class, ['created_at' => now()->subDay()]);
        $newest = $this->create(ShopOrderReview::class, ['created_at' => now()]);

        Livewire::test(ListOrderReviews::class)->assertCanSeeTableRecords([$newest, $middle, $oldest], inOrder: true);
    }

    #[Test]
    public function itShowsEachReviewedProductWithItsRatingAndTheFullReview(): void
    {
        $review = $this->create(ShopOrderReview::class, ['name' => 'Jane']);
        $product = $this->create(ShopProduct::class, ['title' => 'Travel Card']);
        $text = str_repeat('Really handy when travelling abroad. ', 6);

        $this->build(ShopOrderReviewItem::class)->forReview($review)->forProduct($product)->create(['rating' => 5, 'review' => $text]);

        Livewire::test(ListOrderReviews::class)
            ->assertSee('Jane')
            ->assertSee('Travel Card')
            ->assertSee('5 stars')
            ->assertSeeHtml('text-green-700')
            ->assertSee(mb_trim($text));
    }

    #[Test]
    public function itLinksTheOrderKeyToTheOrderInANewTab(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $review = $this->build(ShopOrderReview::class)->forOrder($order)->create();

        Livewire::test(ListOrderReviews::class)
            ->assertTableColumnStateSet('order.order_key', $order->order_key, $review)
            ->assertSeeHtml('href="' . OrderResource::getUrl('view', ['record' => $order]) . '"')
            ->assertSeeHtml('target="_blank"');
    }

    #[Test]
    public function itSearchesByName(): void
    {
        $jane = $this->create(ShopOrderReview::class, ['name' => 'Jane Smith']);
        $bob = $this->create(ShopOrderReview::class, ['name' => 'Bob Jones']);

        Livewire::test(ListOrderReviews::class)
            ->searchTable('Jane')
            ->assertCanSeeTableRecords([$jane])
            ->assertCanNotSeeTableRecords([$bob]);
    }

    #[Test]
    public function itSearchesByOrderKey(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $other = $this->build(ShopOrder::class)->asShipped()->create();

        $match = $this->build(ShopOrderReview::class)->forOrder($order)->create();
        $miss = $this->build(ShopOrderReview::class)->forOrder($other)->create();

        Livewire::test(ListOrderReviews::class)
            ->searchTable((string) $order->order_key)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$miss]);
    }

    #[Test]
    public function itFiltersToReviewsWithThreeStarsOrFewer(): void
    {
        $low = $this->create(ShopOrderReview::class);
        $high = $this->create(ShopOrderReview::class);

        $this->build(ShopOrderReviewItem::class)->forReview($low)->create(['rating' => 5]);
        $this->build(ShopOrderReviewItem::class)->forReview($low)->create(['rating' => 3]);
        $this->build(ShopOrderReviewItem::class)->forReview($high)->create(['rating' => 4]);

        Livewire::test(ListOrderReviews::class)
            ->filterTable('low_rating')
            ->assertCanSeeTableRecords([$low])
            ->assertCanNotSeeTableRecords([$high]);
    }

    #[Test]
    public function itFiltersToReviewsWithWrittenText(): void
    {
        $written = $this->create(ShopOrderReview::class);
        $empty = $this->create(ShopOrderReview::class);
        $missing = $this->create(ShopOrderReview::class);

        $this->build(ShopOrderReviewItem::class)->forReview($written)->create(['review' => 'Great']);
        $this->build(ShopOrderReviewItem::class)->forReview($empty)->create(['review' => '']);
        $this->build(ShopOrderReviewItem::class)->forReview($missing)->create(['review' => null]);

        Livewire::test(ListOrderReviews::class)
            ->filterTable('has_written_review')
            ->assertCanSeeTableRecords([$written])
            ->assertCanNotSeeTableRecords([$empty, $missing]);
    }

    #[Test]
    public function itHasNoRecordActions(): void
    {
        $this->create(ShopOrderReview::class);

        $table = Livewire::test(ListOrderReviews::class)->instance()->getTable();

        $this->assertEmpty($table->getRecordActions());
    }
}
