<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalCards\Tables;

use App\Filament\Resources\Shop\DigitalCards\Pages\ListDigitalCards;
use App\Models\Shop\ShopDigitalCard;
use App\Models\Shop\ShopDigitalCardPrice;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DigitalCardsTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Bus::fake();

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsCardsThatAreNotLive(): void
    {
        $notLive = $this->build(ShopDigitalCard::class)->notLive()->create();

        Livewire::test(ListDigitalCards::class)->assertCanSeeTableRecords([$notLive]);
    }

    #[Test]
    public function eachRowHasAnEditAction(): void
    {
        $card = $this->create(ShopDigitalCard::class);

        Livewire::test(ListDigitalCards::class)->assertActionVisible(TestAction::make('edit')->table($card));
    }

    #[Test]
    public function itSearchesByTheNativeLanguage(): void
    {
        $spanish = $this->create(ShopDigitalCard::class, ['native_language' => 'Español']);
        $french = $this->create(ShopDigitalCard::class, ['native_language' => 'Français']);

        Livewire::test(ListDigitalCards::class)
            ->searchTable('Español')
            ->assertCanSeeTableRecords([$spanish])
            ->assertCanNotSeeTableRecords([$french]);
    }

    #[Test]
    public function aCardWithoutItsOwnPriceShowsAsShared(): void
    {
        $card = $this->create(ShopDigitalCard::class);

        Livewire::test(ListDigitalCards::class)->assertTableColumnStateSet('price_lines', ['Shared'], $card);
    }

    #[Test]
    public function aCardWithItsOwnPriceShowsBothPrices(): void
    {
        $card = $this->create(ShopDigitalCard::class);

        $this->build(ShopDigitalCardPrice::class)->forCard($card)->create(['price' => 350, 'price_with_physical_product' => 125]);

        Livewire::test(ListDigitalCards::class)
            ->assertTableColumnStateSet('price_lines', ['Individual Price £3.50', 'Physical Bundle Price £1.25'], $card);
    }
}
