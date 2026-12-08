<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalOrders\Pages;

use App\Filament\Resources\Shop\DigitalOrders\Pages\ViewDigitalOrder;
use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewDigitalOrderTest extends TestCase
{
    protected ShopOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->order = $this->build(ShopOrder::class)->asPaid()->create(['order_key' => 'ABC123', 'is_digital_only' => true]);
    }

    #[Test]
    public function itShowsEveryPanelInNovasOrder(): void
    {
        $this->viewPage()->assertSeeInOrder([
            'Order ID',
            'Order Date',
            'Digital Items',
            'Customer',
            'Payment',
            'Refunds',
        ]);
    }

    #[Test]
    public function itShowsTheOrderAndCustomer(): void
    {
        $this->viewPage()
            ->assertSee('ABC123')
            ->assertSee((string) $this->order->customer?->name);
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

    protected function viewPage(): Testable
    {
        return Livewire::test(ViewDigitalOrder::class, ['record' => $this->order->id]);
    }
}
