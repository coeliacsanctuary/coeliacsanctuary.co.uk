<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\PostagePrices\Pages;

use App\Enums\Shop\PostageArea;
use App\Filament\Resources\Shop\PostagePrices\Pages\ListPostagePrices;
use App\Models\Shop\ShopPostagePrice;
use App\Models\User;
use Database\Seeders\ShopScaffoldingSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListPostagePricesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->seed(ShopScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itOnlyListsUkPricesInMaxWeightOrder(): void
    {
        $heavy = $this->create(ShopPostagePrice::class, ['max_weight' => 500]);
        $light = $this->create(ShopPostagePrice::class, ['max_weight' => 100]);
        $europe = $this->create(ShopPostagePrice::class, ['postage_country_area_id' => PostageArea::EUROPE, 'max_weight' => 50]);

        Livewire::test(ListPostagePrices::class)
            ->assertCanSeeTableRecords([$light, $heavy], inOrder: true)
            ->assertCanNotSeeTableRecords([$europe]);
    }
}
