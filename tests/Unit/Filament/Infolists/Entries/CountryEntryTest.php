<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Infolists\Entries;

use App\Filament\Resources\Shop\Baskets\Pages\ViewBasket;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPostageCountry;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryEntryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itRendersTheFlagAndCountryName(): void
    {
        $country = $this->create(ShopPostageCountry::class, ['country' => 'Ireland', 'iso_code' => 'IE']);

        $basket = $this->build(ShopOrder::class)->asBasket()->create(['postage_country_id' => $country->id]);

        Livewire::test(ViewBasket::class, ['record' => $basket->id])
            ->assertSeeHtml('https://flagcdn.com/32x24/ie.png')
            ->assertSeeHtml('<span>Ireland</span>');
    }
}
