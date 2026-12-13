<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Categories\RelationManagers;

use App\Filament\Resources\Shop\Categories\Pages\ViewCategory;
use App\Filament\Resources\Shop\Categories\RelationManagers\ProductsRelationManager;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductsRelationManagerTest extends TestCase
{
    protected ShopCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->category = $this->create(ShopCategory::class);
    }

    #[Test]
    public function itIsShownOnTheCategoryPage(): void
    {
        Livewire::test(ViewCategory::class, ['record' => $this->category->getRouteKey()])
            ->assertSeeLivewire(ProductsRelationManager::class);
    }

    #[Test]
    public function itOnlyListsProductsInTheCategory(): void
    {
        $inCategory = $this->product($this->category);
        $elsewhere = $this->product($this->create(ShopCategory::class));

        $this->productsPanel()
            ->assertCanSeeTableRecords([$inCategory])
            ->assertCanNotSeeTableRecords([$elsewhere]);
    }

    #[Test]
    public function itOpensTheCreateProductPageForTheCategory(): void
    {
        $this->productsPanel()->assertActionHasUrl(
            TestAction::make('create')->table(),
            ProductResource::getUrl('create', ['category' => $this->category->id]),
        );
    }

    protected function product(ShopCategory $category): ShopProduct
    {
        $product = $this->build(ShopProduct::class)->inCategory($category)->create();

        $this->build(ShopProductVariant::class)->belongsToProduct($product)->create();

        return $product;
    }

    protected function productsPanel(): Testable
    {
        return Livewire::test(ProductsRelationManager::class, [
            'ownerRecord' => $this->category,
            'pageClass' => ViewCategory::class,
        ]);
    }
}
