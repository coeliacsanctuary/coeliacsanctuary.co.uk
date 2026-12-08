<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use App\Actions\Shop\GetDailyStockAction;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GetDailyStockActionTest extends TestCase
{
    protected ShopCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = $this->create(ShopCategory::class, ['title' => 'Cards']);
    }

    #[Test]
    public function itReturnsAnEmptyCollectionWhenThereAreNoOrders(): void
    {
        $this->assertTrue($this->callAction(GetDailyStockAction::class)->isEmpty());
    }

    #[Test]
    public function itIncludesPaidAndReadyOrdersOnly(): void
    {
        $paid = $this->createVariant('Paid Product');
        $ready = $this->createVariant('Ready Product');
        $shipped = $this->createVariant('Shipped Product');
        $basket = $this->createVariant('Basket Product');

        $this->addToOrder($this->build(ShopOrder::class)->asPaid()->create(), $paid);
        $this->addToOrder($this->build(ShopOrder::class)->asReady()->create(), $ready);
        $this->addToOrder($this->build(ShopOrder::class)->asShipped()->create(), $shipped);
        $this->addToOrder($this->build(ShopOrder::class)->asBasket()->create(), $basket);

        $titles = $this->callAction(GetDailyStockAction::class)->get('Cards')->pluck('title')->all();

        $this->assertSame(['Paid Product', 'Ready Product'], $titles);
    }

    #[Test]
    public function itSumsTheSameVariantAcrossOrders(): void
    {
        $variant = $this->createVariant('Product');

        $this->addToOrder($this->build(ShopOrder::class)->asPaid()->create(), $variant, 3);
        $this->addToOrder($this->build(ShopOrder::class)->asReady()->create(), $variant, 2);

        $this->assertSame(
            [['title' => 'Product', 'quantity' => 5]],
            $this->callAction(GetDailyStockAction::class)->get('Cards')->all(),
        );
    }

    #[Test]
    public function itListsEachVariantOfAProductSeparately(): void
    {
        $product = $this->build(ShopProduct::class)->inCategory($this->category)->create(['title' => 'Product']);
        $first = $this->build(ShopProductVariant::class)->belongsToProduct($product)->create(['title' => 'English']);
        $second = $this->build(ShopProductVariant::class)->belongsToProduct($product)->create(['title' => 'Spanish']);

        $order = $this->build(ShopOrder::class)->asPaid()->create();

        $this->addToOrder($order, $first, 3);
        $this->addToOrder($order, $second, 2);

        $this->assertSame(
            [
                ['title' => 'Product (English)', 'quantity' => 3],
                ['title' => 'Product (Spanish)', 'quantity' => 2],
            ],
            $this->callAction(GetDailyStockAction::class)->get('Cards')->all(),
        );
    }

    #[Test]
    public function itUsesTheProductTitleOnlyWhenTheVariantHasNoTitle(): void
    {
        $this->addToOrder($this->build(ShopOrder::class)->asPaid()->create(), $this->createVariant('Product', ''));

        $this->assertSame('Product', $this->callAction(GetDailyStockAction::class)->get('Cards')->first()['title']);
    }

    #[Test]
    public function itGroupsAProductUnderItsLowestIdCategoryOnly(): void
    {
        $other = $this->create(ShopCategory::class, ['title' => 'Badges']);

        $product = $this->build(ShopProduct::class)
            ->inCategory($other)
            ->inCategory($this->category)
            ->create(['title' => 'Product']);

        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($product)->create(['title' => '']);

        $this->addToOrder($this->build(ShopOrder::class)->asPaid()->create(), $variant);

        $this->assertSame(['Cards'], $this->callAction(GetDailyStockAction::class)->keys()->all());
    }

    #[Test]
    public function itSortsCategoriesAndProductsAlphabetically(): void
    {
        $badges = $this->create(ShopCategory::class, ['title' => 'Badges']);

        $order = $this->build(ShopOrder::class)->asPaid()->create();

        $this->addToOrder($order, $this->createVariant('Zebra'));
        $this->addToOrder($order, $this->createVariant('Apple'));
        $this->addToOrder($order, $this->createVariant('Badge', '', $badges));

        $stock = $this->callAction(GetDailyStockAction::class);

        $this->assertSame(['Badges', 'Cards'], $stock->keys()->all());
        $this->assertSame(['Apple', 'Zebra'], $stock->get('Cards')->pluck('title')->all());
    }

    #[Test]
    public function itIncludesVariantsThatAreNoLongerLive(): void
    {
        $product = $this->build(ShopProduct::class)->inCategory($this->category)->create(['title' => 'Product']);
        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($product)->notLive()->create(['title' => '']);

        $this->addToOrder($this->build(ShopOrder::class)->asPaid()->create(), $variant);

        $this->assertSame('Product', $this->callAction(GetDailyStockAction::class)->get('Cards')->first()['title']);
    }

    protected function createVariant(string $productTitle, string $variantTitle = '', ?ShopCategory $category = null): ShopProductVariant
    {
        $product = $this->build(ShopProduct::class)
            ->inCategory($category ?? $this->category)
            ->create(['title' => $productTitle]);

        return $this->build(ShopProductVariant::class)
            ->belongsToProduct($product)
            ->create(['title' => $variantTitle]);
    }

    protected function addToOrder(ShopOrder $order, ShopProductVariant $variant, int $quantity = 1): void
    {
        $this->build(ShopOrderItem::class)
            ->inOrder($order)
            ->inVariant($variant)
            ->create(['product_id' => $variant->product_id, 'quantity' => $quantity]);
    }
}
