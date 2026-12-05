<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalCards\Pages;

use App\Enums\Shop\DigitalCardType;
use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Filament\Resources\Shop\DigitalCards\Pages\EditDigitalCard;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopDigitalCard;
use App\Models\Shop\ShopDigitalCardPrice;
use App\Models\Shop\ShopDigitalCardType;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Database\Seeders\ShopScaffoldingSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Bus;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EditDigitalCardTest extends TestCase
{
    protected ShopDigitalCard $card;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Bus::fake();

        $this->seed(ShopScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));

        $this->card = $this->create(ShopDigitalCard::class, ['title' => 'Spanish Travel Card', 'slug' => 'spanish-travel-card']);
    }

    #[Test]
    public function itUpdatesTheCard(): void
    {
        $this->editPage()
            ->fillForm(['title' => 'Spanish Coeliac Travel Card', 'native_language' => 'Castellano'])
            ->call('save')
            ->assertNotified()
            ->assertHasNoFormErrors();

        $this->card->refresh();

        $this->assertSame('Spanish Coeliac Travel Card', $this->card->title);
        $this->assertSame('Castellano', $this->card->native_language);
    }

    #[Test]
    public function theSlugCannotBeChanged(): void
    {
        $this->editPage()->assertSchemaComponentStateSet('slug', 'spanish-travel-card')->assertFormFieldDisabled('slug');
    }

    #[Test]
    public function theSharedPriceIsOnForACardWithoutItsOwnPrice(): void
    {
        $this->editPage()->assertSchemaComponentStateSet('shared_price', true);
    }

    #[Test]
    public function theSharedPriceIsOffAndThePriceIsInPoundsForACardWithItsOwnPrice(): void
    {
        $this->build(ShopDigitalCardPrice::class)->forCard($this->card)->create(['price' => 350]);

        $this->editPage()
            ->assertSchemaComponentStateSet('shared_price', false)
            ->assertSchemaComponentStateSet('price.price', '3.50');
    }

    #[Test]
    public function itUpdatesTheCardsOwnPrice(): void
    {
        $this->build(ShopDigitalCardPrice::class)->forCard($this->card)->create(['price' => 350]);

        $this->editPage()->fillForm(['price.price' => '4.25'])->call('save')->assertHasNoFormErrors();

        $this->assertSame(425, $this->card->price()->sole()->price);
    }

    #[Test]
    public function turningOnTheSharedPriceDeletesTheCardsOwnPrice(): void
    {
        $this->build(ShopDigitalCardPrice::class)->forCard($this->card)->create();

        $this->editPage()->fillForm(['shared_price' => true])->call('save')->assertHasNoFormErrors();

        $this->assertFalse($this->card->price()->exists());
        $this->assertTrue(ShopDigitalCardPrice::query()->where('digital_card_id', 0)->exists());
    }

    #[Test]
    public function turningOffTheLinkedProductClearsThePhysicalProduct(): void
    {
        $category = $this->create(ShopCategory::class);

        ShopDigitalCardType::query()->withoutGlobalScopes()->whereKey(DigitalCardType::STANDARD->value)->update(['category_id' => $category->id]);

        $product = $this->build(ShopProduct::class)->inCategory($category)->create();
        $this->build(ShopProductVariant::class)->belongsToProduct($product)->create();

        $this->card->update(['enable_physical_addons' => true, 'product_id' => $product->id]);

        $this->editPage()->fillForm(['enable_physical_addons' => false])->call('save')->assertHasNoFormErrors();

        $this->card->refresh();

        $this->assertFalse($this->card->enable_physical_addons);
        $this->assertNull($this->card->product_id);
    }

    #[Test]
    public function itDoesNotShowTheRelationManagers(): void
    {
        $this->assertSame([], $this->editPage()->instance()->getRelationManagers());
    }

    #[Test]
    public function itRedirectsToTheCardPage(): void
    {
        $this->editPage()->call('save')->assertRedirect(DigitalCardResource::getUrl('view', ['record' => $this->card]));
    }

    protected function editPage(): Testable
    {
        return Livewire::test(EditDigitalCard::class, ['record' => $this->card->getRouteKey()]);
    }
}
