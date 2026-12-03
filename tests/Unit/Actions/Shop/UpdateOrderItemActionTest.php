<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use App\Actions\Shop\UpdateOrderItemAction;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UpdateOrderItemActionTest extends TestCase
{
    protected ShopProductVariant $oldVariant;

    protected ShopOrderItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->oldVariant = $this->create(ShopProductVariant::class, ['quantity' => 10]);

        $this->item = $this->build(ShopOrderItem::class)
            ->inOrder($this->build(ShopOrder::class)->asPaid()->create())
            ->inProduct($this->oldVariant->product)
            ->inVariant($this->oldVariant)
            ->createQuietly(['quantity' => 2, 'product_title' => 'Old Product']);
    }

    #[Test]
    public function itSwapsTheItemToTheNewVariantAndProduct(): void
    {
        $newVariant = $this->create(ShopProductVariant::class, ['quantity' => 10]);

        $this->callAction(UpdateOrderItemAction::class, $this->item, $newVariant->product, $newVariant);

        $this->item->refresh();

        $this->assertSame($newVariant->product_id, $this->item->product_id);
        $this->assertSame($newVariant->id, $this->item->product_variant_id);
        $this->assertSame($newVariant->product->title, $this->item->product_title);
    }

    #[Test]
    public function itMovesTheStockFromTheNewVariantBackToTheOldOne(): void
    {
        $newVariant = $this->create(ShopProductVariant::class, ['quantity' => 10]);

        $this->callAction(UpdateOrderItemAction::class, $this->item, $newVariant->product, $newVariant);

        $this->assertSame(12, $this->oldVariant->refresh()->quantity);
        $this->assertSame(8, $newVariant->refresh()->quantity);
    }

    #[Test]
    public function itUsesTheProductsFirstVariantWhenNoVariantIsGiven(): void
    {
        $newProduct = $this->create(ShopProduct::class);
        $firstVariant = $this->create(ShopProductVariant::class, ['product_id' => $newProduct->id]);

        $this->callAction(UpdateOrderItemAction::class, $this->item, $newProduct);

        $this->assertSame($firstVariant->id, $this->item->refresh()->product_variant_id);
    }

    #[Test]
    public function itLeavesStockAndTitleAloneWhenTheVariantIsUnchanged(): void
    {
        $this->callAction(UpdateOrderItemAction::class, $this->item, $this->oldVariant->product, $this->oldVariant);

        $this->assertSame(10, $this->oldVariant->refresh()->quantity);
        $this->assertSame('Old Product', $this->item->refresh()->product_title);
    }
}
