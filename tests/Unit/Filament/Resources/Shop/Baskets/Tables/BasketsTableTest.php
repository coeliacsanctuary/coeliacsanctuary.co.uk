<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Baskets\Tables;

use App\Filament\Resources\Shop\Baskets\Pages\ListBaskets;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPostageCountry;
use App\Models\User;
use Database\Factories\ShopOrderFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BasketsTableTest extends TestCase
{
    protected ShopPostageCountry $country;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->country = $this->create(ShopPostageCountry::class);
    }

    #[Test]
    public function itListsBasketsPendingAndExpiredOrders(): void
    {
        $basket = $this->order($this->build(ShopOrder::class)->asBasket());
        $pending = $this->order($this->build(ShopOrder::class)->asPending());
        $expired = $this->order($this->build(ShopOrder::class)->asExpired());

        Livewire::test(ListBaskets::class)->assertCanSeeTableRecords([$basket, $pending, $expired]);
    }

    #[Test]
    public function itDoesNotListPaidOrders(): void
    {
        $paid = $this->order($this->build(ShopOrder::class)->asPaid());

        Livewire::test(ListBaskets::class)->assertCanNotSeeTableRecords([$paid]);
    }

    #[Test]
    public function itShowsTheItemCountsAndSubtotal(): void
    {
        $basket = $this->order($this->build(ShopOrder::class)->asBasket());

        $this->build(ShopOrderItem::class)->toBasket($basket)->createQuietly(['product_price' => 250, 'quantity' => 2]);
        $this->build(ShopOrderDigitalItem::class)->createQuietly(['order_id' => $basket->id, 'digital_card_price' => 300]);

        Livewire::test(ListBaskets::class)
            ->assertTableColumnStateSet('items_count', 1, $basket)
            ->assertTableColumnStateSet('digital_items_count', 1, $basket)
            ->assertTableColumnStateSet('subtotal', 800, $basket);
    }

    #[Test]
    public function itLabelsTheStatus(): void
    {
        $basket = $this->order($this->build(ShopOrder::class)->asBasket());

        Livewire::test(ListBaskets::class)->assertTableColumnFormattedStateSet('state_id', 'Basket', $basket);
    }

    #[Test]
    public function itShowsTheCountry(): void
    {
        $basket = $this->order($this->build(ShopOrder::class)->asBasket());

        Livewire::test(ListBaskets::class)->assertTableColumnStateSet('postageCountry.country', 'United Kingdom', $basket);
    }

    protected function order(ShopOrderFactory $factory): ShopOrder
    {
        return $factory->create(['postage_country_id' => $this->country->id]);
    }
}
