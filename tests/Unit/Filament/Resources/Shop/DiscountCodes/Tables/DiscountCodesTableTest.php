<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes\Tables;

use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Filament\Resources\Shop\DiscountCodes\Pages\ListDiscountCodes;
use App\Models\Shop\ShopDiscountCode;
use App\Models\Shop\ShopDiscountCodesUsed;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountCodesTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsTheNewestDiscountCodesFirst(): void
    {
        $older = $this->create(ShopDiscountCode::class);
        $newer = $this->create(ShopDiscountCode::class);

        Livewire::test(ListDiscountCodes::class)->assertCanSeeTableRecords([$newer, $older], inOrder: true);
    }

    #[Test]
    #[DataProvider('searchableColumns')]
    public function itSearchesTheDiscountCodes(string $value): void
    {
        $match = $this->create(ShopDiscountCode::class, ['name' => 'Summer Sale', 'code' => 'SUMMER10']);
        $other = $this->create(ShopDiscountCode::class, ['name' => 'Winter Sale', 'code' => 'WINTER20']);

        Livewire::test(ListDiscountCodes::class)
            ->searchTable($value)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public static function searchableColumns(): array
    {
        return [
            'by name' => ['Summer'],
            'by code' => ['SUMMER10'],
        ];
    }

    #[Test]
    public function itSearchesTheDiscountCodesById(): void
    {
        $match = $this->create(ShopDiscountCode::class);
        $other = $this->create(ShopDiscountCode::class);

        Livewire::test(ListDiscountCodes::class)
            ->searchTable((string) $match->id)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }

    #[Test]
    public function itShowsAPercentageDeduction(): void
    {
        $discountCode = $this->build(ShopDiscountCode::class)->percentageDiscount()->create(['deduction' => 15]);

        Livewire::test(ListDiscountCodes::class)
            ->assertTableColumnFormattedStateSet('type_id', 'Percentage', $discountCode)
            ->assertTableColumnFormattedStateSet('deduction', '15%', $discountCode);
    }

    #[Test]
    public function itShowsAMoneyDeductionInPounds(): void
    {
        $discountCode = $this->build(ShopDiscountCode::class)->moneyDiscount()->create(['deduction' => 550]);

        Livewire::test(ListDiscountCodes::class)
            ->assertTableColumnFormattedStateSet('type_id', 'Money Deduction', $discountCode)
            ->assertTableColumnFormattedStateSet('deduction', '£5.50', $discountCode);
    }

    #[Test]
    public function itShowsTheMinSpendAndMaxClaims(): void
    {
        $discountCode = $this->create(ShopDiscountCode::class, ['min_spend' => 2050, 'max_claims' => 25]);

        Livewire::test(ListDiscountCodes::class)
            ->assertTableColumnFormattedStateSet('min_spend', '£20.50', $discountCode)
            ->assertTableColumnFormattedStateSet('max_claims', '25', $discountCode);
    }

    #[Test]
    public function itShowsNoneWhenThereIsNoMinSpendOrMaxClaims(): void
    {
        $discountCode = $this->create(ShopDiscountCode::class, ['min_spend' => 0, 'max_claims' => 0]);

        Livewire::test(ListDiscountCodes::class)
            ->assertTableColumnFormattedStateSet('min_spend', 'None', $discountCode)
            ->assertTableColumnFormattedStateSet('max_claims', 'None', $discountCode);
    }

    #[Test]
    public function itShowsHowManyTimesTheCodeHasBeenClaimed(): void
    {
        $discountCode = $this->create(ShopDiscountCode::class);

        $this->build(ShopDiscountCodesUsed::class)->forDiscountCode($discountCode)->count(3)->create();

        Livewire::test(ListDiscountCodes::class)->assertTableColumnStateSet('used_count', 3, $discountCode);
    }

    #[Test]
    public function itOpensTheDiscountCodePage(): void
    {
        $discountCode = $this->create(ShopDiscountCode::class);

        Livewire::test(ListDiscountCodes::class)
            ->assertSeeHtml(DiscountCodeResource::getUrl('view', ['record' => $discountCode]));
    }
}
