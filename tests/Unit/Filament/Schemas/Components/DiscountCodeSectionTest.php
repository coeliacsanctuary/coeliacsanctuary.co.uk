<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Schemas\Components;

use App\Filament\Resources\Shop\DigitalOrders\Pages\ViewDigitalOrder;
use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Models\Shop\ShopDiscountCode;
use App\Models\Shop\ShopDiscountCodesUsed;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountCodeSectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    #[DataProvider('orderPages')]
    public function itLinksTheDiscountCodeToItsPage(string $page, bool $isDigitalOnly): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => $isDigitalOnly]);
        $discountCode = $this->create(ShopDiscountCode::class, ['name' => 'Summer Sale']);

        $this->build(ShopDiscountCodesUsed::class)->forDiscountCode($discountCode)->forOrder($order)->create();

        Livewire::test($page, ['record' => $order->id])
            ->assertSee('Summer Sale')
            ->assertSeeHtml(DiscountCodeResource::getUrl('view', ['record' => $discountCode]));
    }

    public static function orderPages(): array
    {
        return [
            'order' => [ViewOrder::class, false],
            'digital order' => [ViewDigitalOrder::class, true],
        ];
    }
}
