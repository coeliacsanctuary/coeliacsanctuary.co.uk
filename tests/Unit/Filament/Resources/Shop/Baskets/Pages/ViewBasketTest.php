<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Baskets\Pages;

use App\Filament\Resources\Shop\Baskets\Pages\ViewBasket;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPostageCountry;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewBasketTest extends TestCase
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
    public function itShowsTheCustomer(): void
    {
        $customer = $this->create(ShopCustomer::class, ['name' => 'Jane Doe', 'email' => 'jane@example.com', 'phone' => '01234 567890']);

        $basket = $this->build(ShopOrder::class)->asBasket()->forCustomer($customer)->create(['postage_country_id' => $this->country->id]);

        Livewire::test(ViewBasket::class, ['record' => $basket->id])
            ->assertOk()
            ->assertSchemaStateSet([
                'customer.name' => 'Jane Doe',
                'customer.email' => 'jane@example.com',
                'customer.phone' => '01234 567890',
            ]);
    }

    #[Test]
    public function itHidesTheCustomerSectionWhenThereIsNoCustomer(): void
    {
        $basket = $this->build(ShopOrder::class)->asBasket()->create(['postage_country_id' => $this->country->id]);

        Livewire::test(ViewBasket::class, ['record' => $basket->id])
            ->assertOk()
            ->assertDontSee('Customer');
    }

    #[Test]
    public function itCannotViewAPaidOrder(): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['postage_country_id' => $this->country->id]);

        Livewire::test(ViewBasket::class, ['record' => $order->id])->assertNotFound();
    }
}
