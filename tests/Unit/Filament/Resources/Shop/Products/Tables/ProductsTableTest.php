<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\Tables;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\Products\Pages\ListProducts;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPrice;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductsTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itOnlyShowsLiveProductsByDefault(): void
    {
        $live = $this->product();
        $notLive = $this->product(live: false);

        Livewire::test(ListProducts::class)
            ->assertCanSeeTableRecords([$live])
            ->assertCanNotSeeTableRecords([$notLive]);
    }

    #[Test]
    public function itCanFilterToProductsThatAreNotLive(): void
    {
        $live = $this->product();
        $notLive = $this->product(live: false);

        Livewire::test(ListProducts::class)
            ->filterTable('live', false)
            ->assertCanSeeTableRecords([$notLive])
            ->assertCanNotSeeTableRecords([$live]);
    }

    #[Test]
    public function itCanShowAllProducts(): void
    {
        $products = collect([$this->product(), $this->product(live: false)]);

        Livewire::test(ListProducts::class)
            ->filterTable('live', null)
            ->assertCanSeeTableRecords($products);
    }

    #[Test]
    public function itCanFilterByLowQuantity(): void
    {
        $low = $this->product(quantity: 4);
        $plenty = $this->product(quantity: 50);

        Livewire::test(ListProducts::class)
            ->filterTable('quantity', 5)
            ->assertCanSeeTableRecords([$low])
            ->assertCanNotSeeTableRecords([$plenty]);
    }

    #[Test]
    public function itListsPinnedProductsFirstThenByTitle(): void
    {
        $banana = $this->product(['title' => 'Banana']);
        $apple = $this->product(['title' => 'Apple']);
        $pinned = $this->product(['title' => 'Zebra', 'pinned' => true]);

        Livewire::test(ListProducts::class)->assertCanSeeTableRecords([$pinned, $apple, $banana], inOrder: true);
    }

    #[Test]
    public function itShowsTheProductDetailsInEachColumn(): void
    {
        $category = $this->create(ShopCategory::class, ['title' => 'Travel Cards']);
        $product = $this->product(['title' => 'Spanish Card']);
        $product->categories()->attach($category);

        $this->build(ShopPrice::class)->forProduct($product)->create(['price' => 450]);

        $variant = ShopProductVariant::query()->where('product_id', $product->id)->sole();
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $this->build(ShopOrderItem::class)->inOrder($order)->inProduct($product)->inVariant($variant)->createQuietly(['quantity' => 3]);

        Livewire::test(ListProducts::class)
            ->assertTableColumnStateSet('title', 'Spanish Card', $product)
            ->assertTableColumnStateSet('categories_list', 'Travel Cards', $product)
            ->assertTableColumnStateSet('current_price', 450, $product)
            ->assertTableColumnStateSet('total_sold', 3, $product)
            ->assertTableColumnStateSet('sold_last_month', 3, $product)
            ->assertTableColumnStateSet('variant_live', ['Live'], $product);
    }

    #[Test]
    public function itIgnoresSalesFromUnpaidOrders(): void
    {
        $product = $this->product();
        $variant = ShopProductVariant::query()->where('product_id', $product->id)->sole();
        $basket = $this->build(ShopOrder::class)->asBasket()->create();
        $this->build(ShopOrderItem::class)->inOrder($basket)->inProduct($product)->inVariant($variant)->createQuietly(['quantity' => 3]);

        Livewire::test(ListProducts::class)->assertTableColumnStateSet('total_sold', null, $product);
    }

    #[Test]
    public function itShowsALowStockPillUnderTen(): void
    {
        $this->product(quantity: 9);

        Livewire::test(ListProducts::class)->assertSee('Low stock');
    }

    #[Test]
    public function itDoesNotShowALowStockPillAtTenOrMore(): void
    {
        $this->product(quantity: 10);

        Livewire::test(ListProducts::class)->assertDontSee('Low stock');
    }

    #[Test]
    public function itHighlightsTheRowWhenALiveVariantIsUnderFive(): void
    {
        $this->product(quantity: 4);

        Livewire::test(ListProducts::class)->assertSeeHtml('bg-danger-50');
    }

    #[Test]
    public function itIgnoresVariantsThatAreNotLiveForTheStockWarnings(): void
    {
        $product = $this->product(quantity: 50);
        $this->build(ShopProductVariant::class)->belongsToProduct($product)->notLive()->create(['quantity' => 1]);

        Livewire::test(ListProducts::class)
            ->assertDontSee('Low stock')
            ->assertDontSeeHtml('bg-danger-50');
    }

    #[Test]
    public function clickingARowOpensTheProductPage(): void
    {
        $product = $this->product();

        Livewire::test(ListProducts::class)->assertSeeHtml(ProductResource::getUrl('view', ['record' => $product]));
    }

    protected function product(array $attributes = [], bool $live = true, int $quantity = 50): ShopProduct
    {
        $product = $this->create(ShopProduct::class, $attributes);

        $this->build(ShopProductVariant::class)
            ->belongsToProduct($product)
            ->create(['live' => $live, 'quantity' => $quantity]);

        return $product;
    }
}
