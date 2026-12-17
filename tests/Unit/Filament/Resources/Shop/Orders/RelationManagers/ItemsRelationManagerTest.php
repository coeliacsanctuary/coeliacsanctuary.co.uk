<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\RelationManagers;

use App\Actions\Shop\UpdateOrderItemAction;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Filament\Resources\Shop\Orders\RelationManagers\ItemsRelationManager;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ItemsRelationManagerTest extends TestCase
{
    protected ShopCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        $this->actingAs($this->create(User::class));

        $this->category = $this->create(ShopCategory::class);
    }

    #[Test]
    public function itOnlyShowsTheItemsInTheOrder(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $own = $this->item($order);
        $other = $this->item($this->build(ShopOrder::class)->asPaid()->create());

        $this->relationManager($order)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function theProductListOnlyHasProductsInTheSameCategory(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $item = $this->item($order);
        $sameCategory = $this->product();
        $otherCategory = $this->create(ShopProduct::class);

        $this->relationManager($order)
            ->mountAction(TestAction::make('edit')->table($item))
            ->assertSchemaComponentExists('product_id', 'mountedActionSchema0', function (Select $select) use ($sameCategory, $otherCategory, $item): bool {
                $options = array_keys($select->getOptions());

                return in_array($sameCategory->id, $options, true)
                    && in_array($item->product_id, $options, true)
                    && ! in_array($otherCategory->id, $options, true);
            });
    }

    #[Test]
    public function theProductAndVariantCanOnlyBeChangedOnPaidOrReadyOrders(): void
    {
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $item = $this->item($order, 'Large');

        $this->relationManager($order)
            ->mountAction(TestAction::make('edit')->table($item))
            ->assertFormFieldDisabled('product_id', 'mountedActionSchema0')
            ->assertFormFieldDisabled('product_variant_id', 'mountedActionSchema0');
    }

    #[Test]
    public function theVariantIsHiddenWhenTheProductHasNoNamedVariants(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $item = $this->item($order, '');

        $this->relationManager($order)
            ->mountAction(TestAction::make('edit')->table($item))
            ->assertFormFieldHidden('product_variant_id', 'mountedActionSchema0');
    }

    #[Test]
    public function savingHandsTheChosenProductAndVariantToTheUpdateAction(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create();
        $item = $this->item($order, 'Small');
        $newVariant = $this->create(ShopProductVariant::class, ['product_id' => $item->product_id, 'title' => 'Large']);

        $this->expectAction(UpdateOrderItemAction::class, [
            fn (ShopOrderItem $argument, ShopProduct $product, ?ShopProductVariant $variant): bool => $argument->is($item)
                && $product->id === $item->product_id
                && $variant?->id === $newVariant->id,
        ]);

        $this->relationManager($order)
            ->callAction(TestAction::make('edit')->table($item), ['product_variant_id' => $newVariant->id])
            ->assertHasNoFormErrors();
    }

    protected function product(string $variantTitle = ''): ShopProduct
    {
        $product = $this->create(ShopProduct::class);
        $product->categories()->attach($this->category);
        $product->addMedia(UploadedFile::fake()->image('product.jpg'))->toMediaCollection('primary');

        $this->create(ShopProductVariant::class, ['product_id' => $product->id, 'title' => $variantTitle]);

        return $product;
    }

    protected function item(ShopOrder $order, string $variantTitle = ''): ShopOrderItem
    {
        $product = $this->product($variantTitle);

        /** @var ShopProductVariant $variant */
        $variant = $product->variants()->first();

        return $this->build(ShopOrderItem::class)->inOrder($order)->inProduct($product)->inVariant($variant)->createQuietly();
    }

    protected function relationManager(ShopOrder $order): Testable
    {
        return Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $order,
            'pageClass' => ViewOrder::class,
        ]);
    }
}
