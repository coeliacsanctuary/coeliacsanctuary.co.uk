<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\Pages\EditProduct;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Jobs\Shop\SyncProductToGoogleMerchantJob;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopPrice;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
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

class EditProductTest extends TestCase
{
    protected Closure $undoRepeaterFake;

    protected ShopProduct $product;

    protected ShopProductVariant $liveVariant;

    protected ShopProductVariant $notLiveVariant;

    protected ShopPrice $price;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        Queue::fake();

        $this->seed(ShopScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));

        $this->undoRepeaterFake = Repeater::fake();

        $this->product = $this->build(ShopProduct::class)->inCategory($this->create(ShopCategory::class))->create(['title' => 'Stickers']);

        $this->product->addMedia(UploadedFile::fake()->image('header.jpg'))->toMediaCollection('primary');
        $this->product->addMedia(UploadedFile::fake()->image('social.jpg'))->toMediaCollection('social');

        $this->liveVariant = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->create(['title' => 'Red', 'quantity' => 10]);
        $this->notLiveVariant = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->notLive()->create(['title' => 'Blue', 'quantity' => 3]);

        $this->price = $this->build(ShopPrice::class)->forProduct($this->product)->create(['price' => 450]);
    }

    protected function tearDown(): void
    {
        ($this->undoRepeaterFake)();

        parent::tearDown();
    }

    #[Test]
    public function itFillsTheVariantsIncludingOnesThatAreNotLive(): void
    {
        $variants = $this->editPage()->instance()->form->getRawState()['variants'];

        $this->assertSame(['Red', 'Blue'], array_values(array_column($variants, 'title')));
    }

    #[Test]
    public function itFillsThePriceInPounds(): void
    {
        $prices = $this->editPage()->instance()->form->getRawState()['prices'];

        $this->assertEquals(4.5, reset($prices)['price']);
    }

    #[Test]
    public function itUpdatesTheProduct(): void
    {
        $this->editPage()
            ->fillForm(['title' => 'Coloured Stickers'])
            ->call('save')
            ->assertNotified()
            ->assertHasNoFormErrors();

        $this->assertSame('Coloured Stickers', $this->product->refresh()->title);
    }

    #[Test]
    public function itUpdatesTheVariantQuantitiesAndKeepsNotLiveVariants(): void
    {
        $page = $this->editPage();

        $variants = $page->instance()->form->getRawState()['variants'];
        $variants[array_key_first($variants)]['quantity'] = 25;

        $page->fillForm(['variants' => $variants])->call('save')->assertHasNoFormErrors();

        $this->assertSame(25, $this->liveVariant->refresh()->quantity);
        $this->assertSame(3, $this->notLiveVariant->refresh()->quantity);
        $this->assertFalse($this->notLiveVariant->live);
        $this->assertSame(2, ShopProductVariant::query()->withoutGlobalScopes()->where('product_id', $this->product->id)->count());
    }

    #[Test]
    public function itKeepsThePriceInPenceWhenSaving(): void
    {
        $this->editPage()->call('save')->assertHasNoFormErrors();

        $this->assertSame(450, $this->price->refresh()->price);
    }

    #[Test]
    public function itAddsANewSalePrice(): void
    {
        $page = $this->editPage();

        $prices = $page->instance()->form->getRawState()['prices'];
        $prices[] = ['price' => '3.00', 'sale_price' => true, 'start_at' => now()->toDateString(), 'end_at' => now()->addWeek()->toDateString()];

        $page->fillForm(['prices' => $prices])->call('save')->assertHasNoFormErrors();

        $sale = ShopPrice::query()->where('sale_price', true)->sole();

        $this->assertSame(300, $sale->price);
        $this->assertSame(450, $this->price->refresh()->price);
    }

    #[Test]
    public function itHidesPreviousPricesAndListsTheNewestFirst(): void
    {
        $this->build(ShopPrice::class)->forProduct($this->product)->create(['price' => 100, 'start_at' => now()->subYear(), 'end_at' => now()->subMonths(6)]);
        $this->build(ShopPrice::class)->forProduct($this->product)->onSale()->create(['price' => 300, 'start_at' => now()->subMinute()]);
        $this->build(ShopPrice::class)->forProduct($this->product)->create(['price' => 600, 'start_at' => now()->addWeek()]);

        $prices = $this->editPage()->instance()->form->getRawState()['prices'];

        $this->assertCount(3, $prices);
        $this->assertEquals([6, 3, 4.5], array_values(array_map(fn (array $price) => $price['price'], $prices)));
    }

    #[Test]
    public function savingKeepsThePreviousPricesItHides(): void
    {
        $ended = $this->build(ShopPrice::class)->forProduct($this->product)->create(['start_at' => now()->subYear(), 'end_at' => now()->subMonths(6)]);

        $this->editPage()->call('save')->assertHasNoFormErrors();

        $this->assertNotNull($ended->fresh());
    }

    #[Test]
    public function eachPriceIsLabelledWithItsStatus(): void
    {
        ($this->undoRepeaterFake)();

        $sale = $this->build(ShopPrice::class)->forProduct($this->product)->onSale()->create(['start_at' => now()->subMinute()]);

        $page = $this->editPage();

        $page->assertSchemaComponentExists('prices', checkComponentUsing: function (Repeater $repeater) use ($sale): bool {
            return str_contains((string) $repeater->getItemLabel("record-{$sale->id}"), 'Sale')
                && str_contains((string) $repeater->getItemLabel("record-{$this->price->id}"), 'Was');
        });
    }

    #[Test]
    public function itDoesNotShowTheRelationManagers(): void
    {
        $this->assertSame([], $this->editPage()->instance()->getRelationManagers());
    }

    #[Test]
    public function itRedirectsToTheProductPage(): void
    {
        $this->editPage()->call('save')->assertRedirect(ProductResource::getUrl('view', ['record' => $this->product]));
    }

    #[Test]
    public function itSyncsToGoogleMerchantWhenEnabled(): void
    {
        config()->set('google-merchant.enabled', true);

        $this->editPage()->call('save');

        Queue::assertPushed(SyncProductToGoogleMerchantJob::class);
    }

    protected function editPage(): Testable
    {
        return Livewire::test(EditProduct::class, ['record' => $this->product->getRouteKey()]);
    }
}
