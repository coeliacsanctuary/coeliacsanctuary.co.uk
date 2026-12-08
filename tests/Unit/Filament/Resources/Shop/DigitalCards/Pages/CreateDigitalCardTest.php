<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalCards\Pages;

use App\Enums\Shop\DigitalCardColor;
use App\Enums\Shop\DigitalCardIcon;
use App\Enums\Shop\DigitalCardType;
use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Filament\Resources\Shop\DigitalCards\Pages\CreateDigitalCard;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopDigitalCard;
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

class CreateDigitalCardTest extends TestCase
{
    protected ShopCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Bus::fake();

        $this->seed(ShopScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));

        $this->category = $this->create(ShopCategory::class);

        ShopDigitalCardType::query()->withoutGlobalScopes()->whereKey(DigitalCardType::STANDARD->value)->update(['category_id' => $this->category->id]);
    }

    #[Test]
    public function itCreatesTheCard(): void
    {
        $this->createCard()->assertNotified();

        $card = $this->createdCard();

        $this->assertSame('Spanish Travel Card', $card->title);
        $this->assertSame('spanish-travel-card', $card->slug);
        $this->assertSame(DigitalCardType::STANDARD, $card->type_id);
        $this->assertSame('Spanish', $card->language);
        $this->assertSame('Español', $card->native_language);
        $this->assertSame('Tarjeta', $card->card_title);
        $this->assertSame(DigitalCardColor::RED, $card->cant_eat_colour);
        $this->assertSame(DigitalCardIcon::CROSS, $card->cant_eat_icon);
        $this->assertSame(DigitalCardColor::GREEN, $card->can_eat_colour);
        $this->assertSame(DigitalCardIcon::TICK, $card->can_eat_icon);
    }

    #[Test]
    public function aCardUsingTheSharedPriceHasNoPriceRow(): void
    {
        $this->createCard();

        $this->assertNull($this->createdCard()->price);
    }

    #[Test]
    public function theIndividualPriceFieldsAreHiddenWhenUsingTheSharedPrice(): void
    {
        $this->fillCard()
            ->assertSchemaComponentHidden('price.price')
            ->fillForm(['shared_price' => false])
            ->assertSchemaComponentVisible('price.price');
    }

    #[Test]
    public function itCreatesAnIndividualPriceInPence(): void
    {
        $this->createCard(['shared_price' => false, 'price.price' => '3.50']);

        $price = $this->createdCard()->price;

        $this->assertSame(350, $price->price);
        $this->assertSame(25, $price->price_with_physical_product);
    }

    #[Test]
    public function itCreatesTheBundlePriceWhenTheCardHasALinkedProduct(): void
    {
        $product = $this->linkableProduct();

        $this->createCard([
            'enable_physical_addons' => true,
            'product_id' => $product->id,
            'shared_price' => false,
            'price.price' => '3.50',
            'price.price_with_physical_product' => '1.25',
        ]);

        $this->assertSame($product->id, $this->createdCard()->product_id);
        $this->assertSame(125, $this->createdCard()->price->price_with_physical_product);
    }

    #[Test]
    public function thePhysicalProductIsOnlyShownWhenTheCardHasALinkedProduct(): void
    {
        $this->fillCard()
            ->assertSchemaComponentHidden('product_id')
            ->fillForm(['enable_physical_addons' => true])
            ->assertSchemaComponentVisible('product_id');
    }

    #[Test]
    public function thePhysicalProductIsDisabledUntilATypeIsChosen(): void
    {
        Livewire::test(CreateDigitalCard::class)
            ->fillForm(['enable_physical_addons' => true])
            ->assertFormFieldDisabled('product_id');
    }

    #[Test]
    public function thePhysicalProductOnlyListsLiveProductsInTheTypesCategory(): void
    {
        $linkable = $this->linkableProduct();

        $otherCategory = $this->create(ShopCategory::class);
        $wrongCategory = $this->build(ShopProduct::class)->inCategory($otherCategory)->create();
        $this->build(ShopProductVariant::class)->belongsToProduct($wrongCategory)->create();

        $notLive = $this->build(ShopProduct::class)->inCategory($this->category)->create();
        $this->build(ShopProductVariant::class)->belongsToProduct($notLive)->notLive()->create();

        $this->fillCard(['enable_physical_addons' => true])
            ->assertFormFieldExists('product_id', fn ($field): bool => array_keys($field->getOptions()) === [$linkable->id]);
    }

    #[Test]
    public function changingTheTypeClearsThePhysicalProduct(): void
    {
        $product = $this->linkableProduct();

        $this->fillCard(['enable_physical_addons' => true, 'product_id' => $product->id])
            ->fillForm(['type_id' => DigitalCardType::PLUS->value])
            ->assertSchemaComponentStateSet('product_id', null);
    }

    #[Test]
    public function turningOffTheLinkedProductClearsThePhysicalProduct(): void
    {
        $product = $this->linkableProduct();

        $this->fillCard(['enable_physical_addons' => true, 'product_id' => $product->id])
            ->fillForm(['enable_physical_addons' => false])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull($this->createdCard()->product_id);
    }

    #[Test]
    public function itRejectsASlugAnotherCardAlreadyUses(): void
    {
        $this->create(ShopDigitalCard::class, ['slug' => 'spanish-travel-card']);

        $this->fillCard()->call('create')->assertHasFormErrors(['slug' => 'unique']);
    }

    #[Test]
    public function itRedirectsToTheCardPage(): void
    {
        $this->createCard()->assertRedirect(DigitalCardResource::getUrl('view', ['record' => $this->createdCard()]));
    }

    protected function linkableProduct(): ShopProduct
    {
        $product = $this->build(ShopProduct::class)->inCategory($this->category)->create();

        $this->build(ShopProductVariant::class)->belongsToProduct($product)->create();

        return $product;
    }

    /** @param  array<string, mixed>  $data */
    protected function fillCard(array $data = []): Testable
    {
        return Livewire::test(CreateDigitalCard::class)->fillForm([
            'title' => 'Spanish Travel Card',
            'slug' => 'spanish-travel-card',
            'type_id' => DigitalCardType::STANDARD->value,
            'language' => 'Spanish',
            'native_language' => 'Español',
            'live' => true,
            'card_title' => 'Tarjeta',
            'card_intro' => 'Tengo enfermedad celíaca.',
            'cant_eat_label' => 'No puedo comer',
            'cant_eat_items' => 'Trigo',
            'can_eat_label' => 'Puedo comer',
            'can_eat_items' => 'Arroz',
            'card_outro' => 'Gracias.',
            'card_thank_you' => 'Gracias por ayudarme.',
            ...$data,
        ]);
    }

    /** @param  array<string, mixed>  $data */
    protected function createCard(array $data = []): Testable
    {
        return $this->fillCard($data)->call('create')->assertHasNoFormErrors();
    }

    protected function createdCard(): ShopDigitalCard
    {
        return ShopDigitalCard::query()->withoutGlobalScopes()->sole();
    }
}
