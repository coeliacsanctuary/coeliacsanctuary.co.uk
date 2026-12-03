<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\Pages\CreateProduct;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Jobs\Shop\SyncProductToGoogleMerchantJob;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopPrice;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Database\Seeders\ShopScaffoldingSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateProductTest extends TestCase
{
    protected Closure $undoRepeaterFake;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        Queue::fake();

        $this->travelTo(Carbon::parse('2026-12-03 12:00:00'));

        $this->seed(ShopScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));

        $this->undoRepeaterFake = Repeater::fake();
    }

    protected function tearDown(): void
    {
        ($this->undoRepeaterFake)();

        parent::tearDown();
    }

    #[Test]
    public function itCreatesTheProduct(): void
    {
        $this->createProduct()->assertNotified();

        $product = $this->createdProduct();

        $this->assertSame('Spanish Coeliac Travel Card', $product->title);
        $this->assertSame('spanish-coeliac-travel-card', $product->slug);
        $this->assertSame('A travel card.', $product->description);
        $this->assertSame('A longer description of the travel card.', $product->long_description);
        $this->assertSame('travel,card', $product->meta_keywords);
        $this->assertSame('Buy a travel card.', $product->meta_description);
        $this->assertSame(1, $product->shipping_method_id);
    }

    #[Test]
    public function itCreatesTheVariantsAlongsideTheProduct(): void
    {
        $this->createProduct([
            'variants' => [
                ['title' => 'Small', 'quantity' => 10, 'weight' => 5, 'live' => true, 'short_description' => null, 'icon' => []],
                ['title' => 'Large', 'quantity' => 4, 'weight' => 8, 'live' => false, 'short_description' => 'The big one', 'icon' => []],
            ],
        ]);

        $variants = ShopProductVariant::query()->withoutGlobalScopes()->where('product_id', $this->createdProduct()->id)->orderBy('id')->get();

        $this->assertCount(2, $variants);
        $this->assertSame(['Small', 'Large'], $variants->pluck('title')->all());
        $this->assertSame([10, 4], $variants->pluck('quantity')->all());
        $this->assertSame([true, false], $variants->pluck('live')->all());
        $this->assertSame('The big one', $variants->last()->short_description);
    }

    #[Test]
    public function theVariantTitleIsHiddenWithOnlyOneVariant(): void
    {
        $this->fillProduct()->assertSchemaComponentHidden('variant_title');
    }

    #[Test]
    public function theVariantTitleShowsOnceThereIsMoreThanOneVariant(): void
    {
        $this->fillProduct(['variants' => $this->twoVariants()])->assertSchemaComponentVisible('variant_title');
    }

    #[Test]
    public function aSingleVariantProductKeepsTheDefaultVariantTitle(): void
    {
        $this->createProduct(['variant_title' => 'Size']);

        $this->assertSame('Option', $this->createdProduct()->variant_title);
    }

    #[Test]
    public function itStoresTheVariantTitleForAProductWithMoreThanOneVariant(): void
    {
        $this->createProduct(['variants' => $this->twoVariants(), 'variant_title' => 'Size']);

        $this->assertSame('Size', $this->createdProduct()->variant_title);
    }

    #[Test]
    public function aVariantWithNoTitleIsSavedWithAnEmptyTitle(): void
    {
        $this->createProduct([
            'variants' => [
                ['title' => null, 'quantity' => 10, 'weight' => 5, 'live' => true, 'short_description' => null, 'icon' => []],
            ],
        ]);

        $this->assertSame('', ShopProductVariant::query()->withoutGlobalScopes()->sole()->title);
    }

    #[Test]
    public function itCreatesThePriceInPence(): void
    {
        $this->createProduct();

        $price = ShopPrice::query()->sole();

        $this->assertSame(ShopProduct::class, $price->purchasable_type);
        $this->assertSame($this->createdProduct()->id, $price->purchasable_id);
        $this->assertSame(450, $price->price);
        $this->assertSame('2026-12-03', $price->start_at->toDateString());
    }

    #[Test]
    public function itAttachesTheCategories(): void
    {
        $category = $this->create(ShopCategory::class);

        $this->createProduct(['categories' => [$category->id]]);

        $this->assertSame([$category->id], $this->createdProduct()->categories()->withoutGlobalScopes()->pluck('shop_categories.id')->all());
    }

    #[Test]
    public function itPreselectsTheCategoryFromTheCategoryPage(): void
    {
        $category = $this->create(ShopCategory::class);

        Livewire::withQueryParams(['category' => $category->id])->test(CreateProduct::class)
            ->assertSchemaComponentStateSet('categories', [$category->id]);
    }

    #[Test]
    public function itRejectsASlugAnotherProductAlreadyUses(): void
    {
        $this->create(ShopProduct::class, ['slug' => 'spanish-coeliac-travel-card']);

        $this->fillProduct()->call('create')->assertHasFormErrors(['slug' => 'unique']);
    }

    #[Test]
    public function itAllowsASlugThatACategoryUses(): void
    {
        $this->create(ShopCategory::class, ['slug' => 'spanish-coeliac-travel-card']);

        $this->createProduct();

        $this->assertSame('spanish-coeliac-travel-card', $this->createdProduct()->slug);
    }

    #[Test]
    public function itRequiresACategoryAVariantAndAPrice(): void
    {
        $this->fillProduct(['categories' => [], 'variants' => [], 'prices' => []])
            ->call('create')
            ->assertHasFormErrors(['categories' => 'required', 'variants', 'prices']);
    }

    #[Test]
    public function itRedirectsToTheProductPage(): void
    {
        $this->createProduct()->assertRedirect(ProductResource::getUrl('view', ['record' => $this->createdProduct()]));
    }

    #[Test]
    public function itSyncsToGoogleMerchantWhenEnabled(): void
    {
        config()->set('google-merchant.enabled', true);

        $this->createProduct();

        Queue::assertPushed(SyncProductToGoogleMerchantJob::class);
    }

    #[Test]
    public function itDoesNotSyncToGoogleMerchantWhenDisabled(): void
    {
        config()->set('google-merchant.enabled', false);

        $this->createProduct();

        Queue::assertNotPushed(SyncProductToGoogleMerchantJob::class);
    }

    /** @return array<int, array<string, mixed>> */
    protected function twoVariants(): array
    {
        return [
            ['title' => 'Small', 'quantity' => 10, 'weight' => 5, 'live' => true, 'short_description' => null, 'icon' => []],
            ['title' => 'Large', 'quantity' => 4, 'weight' => 8, 'live' => true, 'short_description' => null, 'icon' => []],
        ];
    }

    protected function fillProduct(array $overrides = []): Testable
    {
        return Livewire::test(CreateProduct::class)
            ->fillForm([
                'title' => 'Spanish Coeliac Travel Card',
                'slug' => 'spanish-coeliac-travel-card',
                'categories' => [$this->create(ShopCategory::class)->id],
                'description' => 'A travel card.',
                'long_description' => 'A longer description of the travel card.',
                'shipping_method_id' => 1,
                'pinned' => false,
                'meta_keywords' => 'travel,card',
                'meta_description' => 'Buy a travel card.',
                'header' => [UploadedFile::fake()->image('header.jpg')],
                'social' => [UploadedFile::fake()->image('social.jpg')],
                'variants' => [
                    ['title' => '', 'quantity' => 10, 'weight' => 5, 'live' => true, 'short_description' => null, 'icon' => []],
                ],
                'prices' => [
                    ['price' => '4.50', 'sale_price' => false, 'start_at' => '2026-12-03', 'end_at' => null],
                ],
                'faqs' => [],
                'google_merchant_enabled' => true,
                ...$overrides,
            ]);
    }

    protected function createProduct(array $overrides = []): Testable
    {
        return $this->fillProduct($overrides)
            ->call('create')
            ->assertHasNoFormErrors();
    }

    protected function createdProduct(): ShopProduct
    {
        return ShopProduct::query()->withoutGlobalScopes()->firstOrFail();
    }
}
