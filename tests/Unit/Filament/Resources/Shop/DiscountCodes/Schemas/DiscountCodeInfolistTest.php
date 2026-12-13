<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes\Schemas;

use App\Filament\Resources\Shop\DiscountCodes\Pages\ViewDiscountCode;
use App\Models\Shop\ShopDiscountCode;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountCodeInfolistTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itShowsTheDiscountCode(): void
    {
        $this->viewPage($this->create(ShopDiscountCode::class, ['name' => 'Summer Sale', 'code' => 'SUMMER10']))
            ->assertSeeInOrder(['Summer Sale', 'SUMMER10', 'Start At', 'End At']);
    }

    #[Test]
    public function itShowsAPercentageDeduction(): void
    {
        $discountCode = $this->build(ShopDiscountCode::class)->percentageDiscount()->create(['deduction' => 15]);

        $this->viewPage($discountCode)->assertSeeInOrder(['Percentage', '15%']);
    }

    #[Test]
    public function itShowsAMoneyDeductionInPounds(): void
    {
        $discountCode = $this->build(ShopDiscountCode::class)->moneyDiscount()->create(['deduction' => 550]);

        $this->viewPage($discountCode)->assertSeeInOrder(['Money Deduction', '£5.50']);
    }

    #[Test]
    public function itShowsTheMinSpendAndMaxClaims(): void
    {
        $this->viewPage($this->create(ShopDiscountCode::class, ['min_spend' => 2050, 'max_claims' => 25]))
            ->assertSeeInOrder(['Min Spend', '£20.50', 'Max Claims', '25']);
    }

    #[Test]
    public function itShowsNoneWhenThereIsNoMinSpendOrMaxClaims(): void
    {
        $this->viewPage($this->create(ShopDiscountCode::class, ['min_spend' => 0, 'max_claims' => 0]))
            ->assertSeeInOrder(['Min Spend', 'None', 'Max Claims', 'None']);
    }

    protected function viewPage(ShopDiscountCode $discountCode): Testable
    {
        return Livewire::test(ViewDiscountCode::class, ['record' => $discountCode->getRouteKey()]);
    }
}
