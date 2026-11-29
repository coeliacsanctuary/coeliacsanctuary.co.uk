<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Baskets\RelationManagers;

use App\Filament\Resources\Shop\Baskets\Pages\ViewBasket;
use App\Filament\Resources\Shop\Baskets\RelationManagers\DigitalItemsRelationManager;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopPostageCountry;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DigitalItemsRelationManagerTest extends TestCase
{
    protected ShopOrder $basket;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->basket = $this->build(ShopOrder::class)->asBasket()->create([
            'postage_country_id' => $this->create(ShopPostageCountry::class)->id,
        ]);
    }

    #[Test]
    public function itOnlyShowsTheDigitalItemsInTheBasket(): void
    {
        $own = $this->build(ShopOrderDigitalItem::class)->createQuietly(['order_id' => $this->basket->id]);
        $other = $this->build(ShopOrderDigitalItem::class)->createQuietly();

        $this->relationManager()
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);
    }

    protected function relationManager(): Testable
    {
        return Livewire::test(DigitalItemsRelationManager::class, [
            'ownerRecord' => $this->basket,
            'pageClass' => ViewBasket::class,
        ]);
    }
}
