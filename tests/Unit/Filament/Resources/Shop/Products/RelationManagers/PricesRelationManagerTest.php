<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Resources\Shop\Products\Pages\ViewProduct;
use App\Filament\Resources\Shop\Products\RelationManagers\PricesRelationManager;
use App\Jobs\Shop\SyncProductToGoogleMerchantJob;
use App\Models\Shop\ShopPrice;
use App\Models\Shop\ShopProduct;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PricesRelationManagerTest extends TestCase
{
    protected ShopProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Queue::fake();

        config()->set('google-merchant.enabled', true);

        $this->travelTo(Carbon::parse('2026-12-03 12:00:00'));

        $this->actingAs($this->create(User::class));

        $this->product = $this->create(ShopProduct::class);
    }

    #[Test]
    public function itShowsTheProductsPrices(): void
    {
        $mine = $this->build(ShopPrice::class)->forProduct($this->product)->create();
        $theirs = $this->build(ShopPrice::class)->forProduct($this->create(ShopProduct::class))->create();

        $this->pricesPanel()
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
    }

    #[Test]
    public function itMarksTheCurrentPrice(): void
    {
        $older = $this->price(['start_at' => '2026-01-01']);
        $current = $this->price(['start_at' => '2026-06-01']);

        $this->pricesPanel()
            ->filterTable('hide_previous', false)
            ->assertTableColumnStateSet('status', 'current', $current)
            ->assertTableColumnStateSet('status', 'previous', $older)
            ->assertSeeHtml('bg-success-50');
    }

    #[Test]
    public function itMarksASaleAndThePriceItWas(): void
    {
        $was = $this->price(['start_at' => '2026-06-01']);
        $sale = $this->price(['start_at' => '2026-12-01', 'end_at' => '2026-12-10', 'sale_price' => true]);

        $this->pricesPanel()
            ->assertTableColumnStateSet('status', 'sale', $sale)
            ->assertTableColumnStateSet('status', 'was', $was)
            ->assertSeeHtml('bg-warning-50');
    }

    #[Test]
    public function itMarksUpcomingPrices(): void
    {
        $this->price(['start_at' => '2026-06-01']);
        $upcoming = $this->price(['start_at' => '2026-12-20', 'sale_price' => true]);

        $this->pricesPanel()->assertTableColumnStateSet('status', 'upcoming', $upcoming);
    }

    #[Test]
    public function itListsTheNewestPricesFirst(): void
    {
        $older = $this->price(['start_at' => '2026-01-01', 'end_at' => '2026-12-20']);
        $newer = $this->price(['start_at' => '2026-06-01', 'end_at' => '2026-12-20']);
        $upcoming = $this->price(['start_at' => '2026-12-25']);

        $this->pricesPanel()
            ->filterTable('hide_previous', false)
            ->assertCanSeeTableRecords([$upcoming, $newer, $older], inOrder: true);
    }

    #[Test]
    public function itHidesPreviousPricesByDefault(): void
    {
        $ended = $this->price(['start_at' => '2026-01-01', 'end_at' => '2026-02-01']);
        $superseded = $this->price(['start_at' => '2026-02-01']);
        $current = $this->price(['start_at' => '2026-06-01']);

        $this->pricesPanel()
            ->assertCanSeeTableRecords([$current])
            ->assertCanNotSeeTableRecords([$ended, $superseded])
            ->filterTable('hide_previous', false)
            ->assertCanSeeTableRecords([$current, $ended, $superseded]);
    }

    #[Test]
    public function previousPricesCanNotBeEdited(): void
    {
        $previous = $this->price(['start_at' => '2026-01-01']);
        $current = $this->price(['start_at' => '2026-06-01']);

        $this->pricesPanel()
            ->filterTable('hide_previous', false)
            ->assertActionHidden(TestAction::make('edit')->table($previous))
            ->assertActionVisible(TestAction::make('edit')->table($current));
    }

    #[Test]
    public function aNewPriceShowsStraightAwayAfterItIsAdded(): void
    {
        $this->price(['start_at' => '2026-06-01']);

        $panel = $this->pricesPanel()
            ->callAction(TestAction::make('create')->table(), [
                'price' => '5.00',
                'sale_price' => false,
                'start_at' => '2026-12-01',
            ]);

        $panel->assertCanSeeTableRecords([ShopPrice::query()->where('price', 500)->sole()]);
    }

    #[Test]
    public function itAddsASalePriceInPenceAndSyncsTheProduct(): void
    {
        $this->pricesPanel()
            ->callAction(TestAction::make('create')->table(), [
                'price' => '3.99',
                'sale_price' => true,
                'start_at' => '2026-12-03',
                'end_at' => '2026-12-10',
            ])
            ->assertHasNoFormErrors();

        $price = ShopPrice::query()->sole();

        $this->assertSame(ShopProduct::class, $price->purchasable_type);
        $this->assertSame($this->product->id, $price->purchasable_id);
        $this->assertSame(399, $price->price);
        $this->assertTrue((bool) $price->sale_price);

        Queue::assertPushed(SyncProductToGoogleMerchantJob::class);
    }

    #[Test]
    public function itEditsAPriceAndSyncsTheProduct(): void
    {
        $price = $this->build(ShopPrice::class)->forProduct($this->product)->create(['price' => 450]);

        $this->pricesPanel()
            ->mountAction(TestAction::make('edit')->table($price))
            ->assertSchemaStateSet(['price' => 4.5])
            ->setActionData(['end_at' => '2026-12-31'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $price->refresh();

        $this->assertSame(450, $price->price);
        $this->assertSame('2026-12-31', $price->end_at->toDateString());

        Queue::assertPushed(SyncProductToGoogleMerchantJob::class);
    }

    #[Test]
    public function pricesCanNotBeDeleted(): void
    {
        $price = $this->build(ShopPrice::class)->forProduct($this->product)->create();

        $this->pricesPanel()->assertActionDoesNotExist(TestAction::make('delete')->table($price));
    }

    protected function price(array $attributes): ShopPrice
    {
        return $this->build(ShopPrice::class)->forProduct($this->product)->create($attributes);
    }

    protected function pricesPanel(): Testable
    {
        return Livewire::test(PricesRelationManager::class, [
            'ownerRecord' => $this->product,
            'pageClass' => ViewProduct::class,
        ]);
    }
}
