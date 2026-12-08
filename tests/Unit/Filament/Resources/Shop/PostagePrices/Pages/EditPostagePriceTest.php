<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\PostagePrices\Pages;

use App\Filament\Resources\Shop\PostagePrices\Pages\EditPostagePrice;
use App\Filament\Resources\Shop\PostagePrices\PostagePriceResource;
use App\Jobs\Shop\SyncShippingToGoogleMerchantJob;
use App\Models\Shop\ShopPostagePrice;
use App\Models\User;
use Database\Seeders\ShopScaffoldingSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EditPostagePriceTest extends TestCase
{
    protected ShopPostagePrice $postagePrice;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Queue::fake();

        $this->seed(ShopScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));

        $this->postagePrice = $this->create(ShopPostagePrice::class, ['max_weight' => 100, 'price' => 150]);
    }

    #[Test]
    public function itFillsThePriceInPounds(): void
    {
        $this->assertEquals(1.5, $this->editPage()->instance()->form->getRawState()['price']);
    }

    #[Test]
    public function itUpdatesThePostagePrice(): void
    {
        $this->editPage()
            ->fillForm(['max_weight' => 250, 'price' => '2.75'])
            ->call('save')
            ->assertNotified()
            ->assertHasNoFormErrors();

        $this->postagePrice->refresh();

        $this->assertSame(250, $this->postagePrice->max_weight);
        $this->assertSame(275, $this->postagePrice->price);
    }

    #[Test]
    public function itKeepsThePriceInPenceWhenSaving(): void
    {
        $this->editPage()->call('save')->assertHasNoFormErrors();

        $this->assertSame(150, $this->postagePrice->refresh()->price);
    }

    #[Test]
    public function theMaxWeightAndPriceAreRequired(): void
    {
        $this->editPage()
            ->fillForm(['max_weight' => null, 'price' => null])
            ->call('save')
            ->assertHasFormErrors(['max_weight' => 'required', 'price' => 'required']);
    }

    #[Test]
    public function itRedirectsToThePostagePricePage(): void
    {
        $this->editPage()->call('save')->assertRedirect(PostagePriceResource::getUrl('view', ['record' => $this->postagePrice]));
    }

    #[Test]
    public function itSyncsShippingToGoogleMerchantWhenEnabled(): void
    {
        config()->set('google-merchant.enabled', true);

        $this->editPage()->call('save');

        Queue::assertPushed(SyncShippingToGoogleMerchantJob::class);
    }

    #[Test]
    public function itDoesNotSyncShippingToGoogleMerchantWhenDisabled(): void
    {
        config()->set('google-merchant.enabled', false);

        $this->editPage()->call('save');

        Queue::assertNotPushed(SyncShippingToGoogleMerchantJob::class);
    }

    protected function editPage(): Testable
    {
        return Livewire::test(EditPostagePrice::class, ['record' => $this->postagePrice->getRouteKey()]);
    }
}
