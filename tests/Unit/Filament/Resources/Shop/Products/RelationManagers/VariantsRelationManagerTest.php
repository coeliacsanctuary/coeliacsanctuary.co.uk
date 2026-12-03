<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Resources\Shop\Products\Pages\ViewProduct;
use App\Filament\Resources\Shop\Products\RelationManagers\VariantsRelationManager;
use App\Jobs\Shop\SyncProductToGoogleMerchantJob;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VariantsRelationManagerTest extends TestCase
{
    protected ShopProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Queue::fake();

        config()->set('google-merchant.enabled', true);

        $this->actingAs($this->create(User::class));

        $this->product = $this->create(ShopProduct::class);
    }

    #[Test]
    public function itShowsTheProductsVariantsIncludingOnesThatAreNotLive(): void
    {
        $live = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->create();
        $notLive = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->notLive()->create();
        $other = $this->create(ShopProductVariant::class);

        $this->variantsPanel()
            ->assertCanSeeTableRecords([$live, $notLive])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function itShowsHowManyOfEachVariantHaveSold(): void
    {
        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->create();
        $order = $this->build(ShopOrder::class)->asShipped()->create();
        $this->build(ShopOrderItem::class)->inOrder($order)->inProduct($this->product)->inVariant($variant)->createQuietly(['quantity' => 4]);

        $this->variantsPanel()->assertTableColumnStateSet('total_sold', 4, $variant);
    }

    #[Test]
    public function itAddsAVariantAndSyncsTheProduct(): void
    {
        $this->variantsPanel()
            ->callAction(TestAction::make('create')->table(), [
                'title' => 'Large',
                'quantity' => 20,
                'weight' => 10,
                'live' => true,
            ])
            ->assertHasNoFormErrors();

        $variant = ShopProductVariant::query()->sole();

        $this->assertSame($this->product->id, $variant->product_id);
        $this->assertSame('Large', $variant->title);
        $this->assertSame(20, $variant->quantity);

        Queue::assertPushed(SyncProductToGoogleMerchantJob::class);
    }

    #[Test]
    public function itEditsAVariantAndSyncsTheProduct(): void
    {
        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->notLive()->create(['quantity' => 2]);

        $this->variantsPanel()
            ->callAction(TestAction::make('edit')->table($variant), ['quantity' => 30])
            ->assertHasNoFormErrors();

        $this->assertSame(30, $variant->refresh()->quantity);

        Queue::assertPushed(SyncProductToGoogleMerchantJob::class);
    }

    #[Test]
    public function variantsCanNotBeDeleted(): void
    {
        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->create();

        $this->variantsPanel()->assertActionDoesNotExist(TestAction::make('delete')->table($variant));
    }

    protected function variantsPanel(): Testable
    {
        return Livewire::test(VariantsRelationManager::class, [
            'ownerRecord' => $this->product,
            'pageClass' => ViewProduct::class,
        ]);
    }
}
