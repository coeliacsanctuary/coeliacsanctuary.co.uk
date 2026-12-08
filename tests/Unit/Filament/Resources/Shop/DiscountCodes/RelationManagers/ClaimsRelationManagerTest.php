<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes\RelationManagers;

use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Filament\Resources\Shop\DiscountCodes\Pages\ViewDiscountCode;
use App\Filament\Resources\Shop\DiscountCodes\RelationManagers\ClaimsRelationManager;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopDiscountCode;
use App\Models\Shop\ShopDiscountCodesUsed;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Database\Factories\ShopOrderFactory;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ClaimsRelationManagerTest extends TestCase
{
    protected ShopDiscountCode $discountCode;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->discountCode = $this->create(ShopDiscountCode::class);
    }

    #[Test]
    public function itListsOrdersThatClaimedTheCode(): void
    {
        $claimed = $this->claimedOrder();
        $otherCode = $this->claimedOrder(discountCode: $this->create(ShopDiscountCode::class));

        $this->claimsPanel()
            ->assertCanSeeTableRecords([$claimed])
            ->assertCanNotSeeTableRecords([$otherCode]);
    }

    #[Test]
    public function itIncludesDigitalOnlyOrders(): void
    {
        $digitalOnly = $this->claimedOrder(['is_digital_only' => true]);

        $this->claimsPanel()->assertCanSeeTableRecords([$digitalOnly]);
    }

    #[Test]
    #[DataProvider('unfinishedOrders')]
    public function itLeavesOutOrdersThatWereNeverCompleted(string $state): void
    {
        $paid = $this->claimedOrder();

        /** @var ShopOrderFactory $factory */
        $factory = $this->build(ShopOrder::class);

        $unfinished = $factory->{$state}()->create();

        $this->build(ShopDiscountCodesUsed::class)->forDiscountCode($this->discountCode)->forOrder($unfinished)->create();

        $this->claimsPanel()
            ->assertCanSeeTableRecords([$paid])
            ->assertCanNotSeeTableRecords([$unfinished]);
    }

    public static function unfinishedOrders(): array
    {
        return [
            'basket' => ['asBasket'],
            'pending' => ['asPending'],
            'expired' => ['asExpired'],
        ];
    }

    #[Test]
    public function itShowsTheDiscountAndTotalFromThePayment(): void
    {
        $order = $this->claimedOrder();

        $order->payment?->update(['discount' => 250, 'total' => 1999]);

        $this->claimsPanel()
            ->assertTableColumnStateSet('payment.discount', 250, $order)
            ->assertTableColumnStateSet('payment.total', 1999, $order);
    }

    #[Test]
    public function itLinksToTheOrderPage(): void
    {
        $order = $this->claimedOrder();

        $this->claimsPanel()->assertSeeHtml(OrderResource::getUrl('view', ['record' => $order]));
    }

    #[Test]
    public function itLinksDigitalOnlyOrdersToTheDigitalOrderPage(): void
    {
        $order = $this->claimedOrder(['is_digital_only' => true]);

        $this->claimsPanel()->assertSeeHtml(DigitalOrderResource::getUrl('view', ['record' => $order]));
    }

    #[Test]
    public function itIsReadOnly(): void
    {
        $this->assertTrue($this->claimsPanel()->instance()->isReadOnly());
    }

    protected function claimedOrder(array $attributes = [], ?ShopDiscountCode $discountCode = null): ShopOrder
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create($attributes);

        $this->build(ShopDiscountCodesUsed::class)
            ->forDiscountCode($discountCode ?? $this->discountCode)
            ->forOrder($order)
            ->create();

        return $order;
    }

    protected function claimsPanel(): Testable
    {
        return Livewire::test(ClaimsRelationManager::class, [
            'ownerRecord' => $this->discountCode,
            'pageClass' => ViewDiscountCode::class,
        ]);
    }
}
