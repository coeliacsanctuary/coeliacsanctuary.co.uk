<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Baskets\RelationManagers;

use App\Filament\Resources\Shop\Baskets\Pages\ViewBasket;
use App\Filament\Resources\Shop\Baskets\RelationManagers\ItemsRelationManager;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPostageCountry;
use App\Models\Shop\ShopProduct;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ItemsRelationManagerTest extends TestCase
{
    protected ShopOrder $basket;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        $this->actingAs($this->create(User::class));

        $this->basket = $this->build(ShopOrder::class)->asBasket()->create([
            'postage_country_id' => $this->create(ShopPostageCountry::class)->id,
        ]);
    }

    #[Test]
    public function itOnlyShowsTheItemsInTheBasket(): void
    {
        $own = $this->item();
        $other = $this->build(ShopOrderItem::class)->inProduct($this->product())->createQuietly();

        $this->relationManager()
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function itShowsTheLineSubtotal(): void
    {
        $item = $this->item(['product_price' => 250, 'quantity' => 3]);

        $this->relationManager()->assertTableColumnStateSet('subtotal', 750, $item);
    }

    /** @param array<string, mixed> $attributes */
    protected function item(array $attributes = []): ShopOrderItem
    {
        return $this->build(ShopOrderItem::class)->toBasket($this->basket)->inProduct($this->product())->createQuietly($attributes);
    }

    protected function product(): ShopProduct
    {
        $product = $this->create(ShopProduct::class);

        $product->addMedia(UploadedFile::fake()->image('product.jpg'))->toMediaCollection('primary');

        return $product;
    }

    protected function relationManager(): Testable
    {
        return Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $this->basket,
            'pageClass' => ViewBasket::class,
        ]);
    }
}
