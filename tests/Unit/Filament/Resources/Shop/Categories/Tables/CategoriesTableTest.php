<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Categories\Tables;

use App\Filament\Resources\Shop\Categories\Pages\ListCategories;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CategoriesTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsCategoriesThatAreNotLive(): void
    {
        $notLive = $this->create(ShopCategory::class);

        Livewire::test(ListCategories::class)->assertCanSeeTableRecords([$notLive]);
    }

    #[Test]
    public function itListsLiveCategoriesFirstThenByTitle(): void
    {
        $notLiveApples = $this->create(ShopCategory::class, ['title' => 'Apples']);
        $liveZebras = $this->liveCategory('Zebras');
        $liveBadges = $this->liveCategory('Badges');
        $notLiveCards = $this->create(ShopCategory::class, ['title' => 'Cards']);

        Livewire::test(ListCategories::class)
            ->assertCanSeeTableRecords([$liveBadges, $liveZebras, $notLiveApples, $notLiveCards], inOrder: true);
    }

    #[Test]
    public function itShowsTheProductCounts(): void
    {
        $category = $this->liveCategory('Badges');

        $this->create(ShopProduct::class)->categories()->attach($category);

        Livewire::test(ListCategories::class)
            ->assertTableColumnStateSet('products_count', 2, $category)
            ->assertTableColumnStateSet('live_products', 1, $category)
            ->assertTableColumnStateSet('is_live', true, $category);
    }

    protected function liveCategory(string $title): ShopCategory
    {
        $category = $this->create(ShopCategory::class, ['title' => $title]);

        $product = $this->build(ShopProduct::class)->inCategory($category)->create();

        $this->build(ShopProductVariant::class)->belongsToProduct($product)->create();

        return $category;
    }
}
