<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Pages;

use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopShippingAddress;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewOrderTest extends TestCase
{
    protected ShopOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->order = $this->build(ShopOrder::class)->asShipped(shippedAt: Carbon::parse('2025-03-05'))->create(['order_key' => 'ABC123']);
    }

    #[Test]
    public function itShowsEveryPanelInNovasOrder(): void
    {
        $this->viewPage()->assertSeeInOrder([
            'Order ID',
            'Order Date',
            'Has Digital Cards',
            'Country',
            'Shipped',
            'View Dispatch Slip',
            'Items',
            'Digital Items',
            'Customer',
            'Address',
            'Payment',
            'Review',
            'Where did you find us?',
            'Refunds',
        ]);
    }

    #[Test]
    public function itShowsTheShippedStatus(): void
    {
        $this->viewPage()->assertSee('Yes, 5th Mar 25');
    }

    #[Test]
    public function theShippedButtonsCallThePageActions(): void
    {
        $order = $this->build(ShopOrder::class)->asReady()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->assertSeeHtml('$wire.mountAction(&#039;shipOrder&#039;)')
            ->assertSeeHtml('$wire.mountAction(&#039;refundOrder&#039;, { cancel: true })');
    }

    #[Test]
    public function itShowsTheCustomerAndAddress(): void
    {
        $this->viewPage()
            ->assertSee('ABC123')
            ->assertSee((string) $this->order->customer?->name)
            ->assertSee((string) $this->order->address?->postcode);
    }

    #[Test]
    public function itHidesTheDiscountCodePanelWhenNoCodeWasUsed(): void
    {
        $this->viewPage()->assertDontSee('Discount Code');
    }

    #[Test]
    public function theCustomerCanBeEdited(): void
    {
        $this->viewPage()
            ->callAction(TestAction::make('editCustomer')->schemaComponent('customer-section'), [
                'name' => 'New Name',
                'email' => 'new@example.com',
                'phone' => '01234',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        /** @var ShopCustomer $customer */
        $customer = $this->order->customer;

        $customer->refresh();

        $this->assertSame('New Name', $customer->name);
        $this->assertSame('new@example.com', $customer->email);
        $this->assertSame('01234', $customer->phone);
    }

    #[Test]
    public function theAddressCanBeEdited(): void
    {
        $this->viewPage()
            ->callAction(TestAction::make('editAddress')->schemaComponent('address-section'), [
                'line_1' => '1 New Street',
                'line_2' => null,
                'line_3' => null,
                'town' => 'Crewe',
                'county' => null,
                'postcode' => 'CW1 1AA',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        /** @var ShopShippingAddress $address */
        $address = $this->order->address;

        $address->refresh();

        $this->assertSame('1 New Street', $address->line_1);
        $this->assertSame('Crewe', $address->town);
        $this->assertSame('CW1 1AA', $address->postcode);
    }

    #[Test]
    public function theAddressNeedsALineOneTownAndPostcode(): void
    {
        $this->viewPage()
            ->callAction(TestAction::make('editAddress')->schemaComponent('address-section'), [
                'line_1' => null,
                'town' => null,
                'postcode' => null,
            ])
            ->assertHasFormErrors(['line_1' => 'required', 'town' => 'required', 'postcode' => 'required']);
    }

    protected function viewPage(): Testable
    {
        return Livewire::test(ViewOrder::class, ['record' => $this->order->id]);
    }
}
