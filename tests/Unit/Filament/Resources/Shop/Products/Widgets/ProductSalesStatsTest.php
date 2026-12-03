<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\Widgets;

use App\Filament\Resources\Shop\Products\Widgets\ProductSalesStats;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use Carbon\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductSalesStatsTest extends TestCase
{
    #[Test]
    public function itShowsTheQuantityAvailableAndWhatHasSold(): void
    {
        $product = $this->create(ShopProduct::class);
        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($product)->create(['quantity' => 12]);
        $this->build(ShopProductVariant::class)->belongsToProduct($product)->notLive()->create(['quantity' => 3]);

        $recent = $this->build(ShopOrder::class)->asPaid()->create();
        $old = $this->build(ShopOrder::class)->asShipped()->create(['created_at' => Carbon::now()->subMonths(2)]);
        $basket = $this->build(ShopOrder::class)->asBasket()->create();

        $this->build(ShopOrderItem::class)->inOrder($recent)->inProduct($product)->inVariant($variant)->createQuietly(['quantity' => 2]);
        $this->build(ShopOrderItem::class)->inOrder($old)->inProduct($product)->inVariant($variant)->createQuietly(['quantity' => 5]);
        $this->build(ShopOrderItem::class)->inOrder($basket)->inProduct($product)->inVariant($variant)->createQuietly(['quantity' => 9]);

        Livewire::test(ProductSalesStats::class, ['record' => $product])
            ->assertSeeInOrder(['Quantity Available', '15', 'Total Sold', '7', 'Sold in last month', '2']);
    }
}
