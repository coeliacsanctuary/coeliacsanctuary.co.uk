<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Resources\Shop\Products\Pages\ViewProduct;
use App\Filament\Resources\Shop\Products\RelationManagers\SearchTermsRelationManager;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\TravelCardSearchTerm;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchTermsRelationManagerTest extends TestCase
{
    protected ShopProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->product = $this->build(ShopProduct::class)
            ->inCategory($this->create(ShopCategory::class, ['slug' => 'standard-coeliac-travel-cards']))
            ->create(['title' => 'Spanish and English Coeliac Travel Card']);
    }

    /** @return array<string, array{string}> */
    public static function travelCardCategories(): array
    {
        return [
            'standard travel cards' => ['standard-coeliac-travel-cards'],
            'coeliac cards' => ['coeliac-cards'],
        ];
    }

    #[Test]
    #[DataProvider('travelCardCategories')]
    public function itShowsOnProductsInTheTravelCardCategories(string $slug): void
    {
        $product = $this->build(ShopProduct::class)->inCategory($this->create(ShopCategory::class, ['slug' => $slug]))->create();

        $this->assertTrue(SearchTermsRelationManager::canViewForRecord($product, ViewProduct::class));
    }

    #[Test]
    public function itDoesNotShowOnOtherProducts(): void
    {
        $product = $this->build(ShopProduct::class)->inCategory($this->create(ShopCategory::class, ['slug' => 'stickers']))->create();

        $this->assertFalse(SearchTermsRelationManager::canViewForRecord($product, ViewProduct::class));
    }

    #[Test]
    public function itShowsTheProductsSearchTerms(): void
    {
        $mine = $this->create(TravelCardSearchTerm::class);
        $theirs = $this->create(TravelCardSearchTerm::class);

        $this->product->travelCardSearchTerms()->attach($mine);

        $this->searchTermsPanel()
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
    }

    #[Test]
    public function itAttachesASearchTermWithItsProductPageSettings(): void
    {
        $term = $this->create(TravelCardSearchTerm::class);

        $this->searchTermsPanel()
            ->callAction(TestAction::make('attach')->table(), [
                'recordId' => $term->id,
                'card_show_on_product_page' => true,
                'card_language' => 'Spanish',
                'card_score' => 80,
            ])
            ->assertHasNoFormErrors();

        $pivot = $this->product->travelCardSearchTerms()->sole()->pivot;

        $this->assertEquals(1, $pivot->card_show_on_product_page);
        $this->assertSame('Spanish', $pivot->card_language);
        $this->assertEquals(80, $pivot->card_score);
    }

    #[Test]
    public function theLanguageOptionsComeFromTheProductTitle(): void
    {
        $term = $this->create(TravelCardSearchTerm::class);

        $this->searchTermsPanel()
            ->mountAction(TestAction::make('attach')->table())
            ->setActionData(['recordId' => $term->id, 'card_show_on_product_page' => true])
            ->assertSchemaComponentExists('card_language', 'mountedActionSchema0', fn (Select $select): bool => $select->getOptions() === [
                'Spanish' => 'Spanish',
                'English' => 'English',
                'both' => 'Both Languages',
            ]);
    }

    #[Test]
    public function theLanguageAndPriorityAreHiddenUnlessShownOnTheProductPage(): void
    {
        $this->searchTermsPanel()
            ->mountAction(TestAction::make('attach')->table())
            ->setActionData(['card_show_on_product_page' => false])
            ->assertSchemaComponentHidden('card_language', 'mountedActionSchema0')
            ->assertSchemaComponentHidden('card_score', 'mountedActionSchema0');
    }

    #[Test]
    public function itEditsTheProductPageSettings(): void
    {
        $term = $this->create(TravelCardSearchTerm::class);

        $this->product->travelCardSearchTerms()->attach($term);

        $this->searchTermsPanel()
            ->callAction(TestAction::make('edit')->table($term), [
                'card_show_on_product_page' => true,
                'card_language' => 'both',
                'card_score' => 50,
            ])
            ->assertHasNoFormErrors();

        $pivot = $this->product->travelCardSearchTerms()->sole()->pivot;

        $this->assertSame('both', $pivot->card_language);
        $this->assertEquals(50, $pivot->card_score);
    }

    #[Test]
    public function itDetachesASearchTerm(): void
    {
        $term = $this->create(TravelCardSearchTerm::class);

        $this->product->travelCardSearchTerms()->attach($term);

        $this->searchTermsPanel()->callAction(TestAction::make('detach')->table($term));

        $this->assertSame(0, $this->product->travelCardSearchTerms()->count());
        $this->assertDatabaseCount(TravelCardSearchTerm::class, 1);
    }

    protected function searchTermsPanel(): Testable
    {
        return Livewire::test(SearchTermsRelationManager::class, [
            'ownerRecord' => $this->product,
            'pageClass' => ViewProduct::class,
        ]);
    }
}
