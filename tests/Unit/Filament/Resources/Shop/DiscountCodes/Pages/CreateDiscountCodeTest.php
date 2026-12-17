<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes\Pages;

use App\Enums\Shop\DiscountCodeType;
use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Filament\Resources\Shop\DiscountCodes\Pages\CreateDiscountCode;
use App\Models\Shop\ShopDiscountCode;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateDiscountCodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->travelTo(Carbon::parse('2030-06-01 10:00:00'));

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itCreatesThePercentageDiscountCode(): void
    {
        $this->fillDiscountCode()->call('create')->assertHasNoFormErrors();

        $discountCode = ShopDiscountCode::query()->sole();

        $this->assertSame('Summer Sale', $discountCode->name);
        $this->assertSame('SUMMER10', $discountCode->code);
        $this->assertSame('2030-06-10 00:00:00', $discountCode->start_at->toDateTimeString());
        $this->assertSame('2030-06-17 23:59:59', $discountCode->end_at->toDateTimeString());
        $this->assertSame(DiscountCodeType::PERCENTAGE, $discountCode->type_id);
        $this->assertSame(10, $discountCode->deduction);
        $this->assertSame(2050, $discountCode->min_spend);
        $this->assertSame(50, $discountCode->max_claims);
    }

    #[Test]
    public function itStoresAMoneyDeductionInPence(): void
    {
        $this->fillDiscountCode(['type_id' => DiscountCodeType::MONEY->value, 'deduction' => '5.50'])
            ->call('create')
            ->assertHasNoFormErrors();

        $discountCode = ShopDiscountCode::query()->sole();

        $this->assertSame(DiscountCodeType::MONEY, $discountCode->type_id);
        $this->assertSame(550, $discountCode->deduction);
    }

    #[Test]
    public function itRedirectsToTheDiscountCodePage(): void
    {
        $this->fillDiscountCode()
            ->call('create')
            ->assertRedirect(DiscountCodeResource::getUrl('view', ['record' => ShopDiscountCode::query()->sole()]));
    }

    protected function fillDiscountCode(array $overrides = []): Testable
    {
        return Livewire::test(CreateDiscountCode::class)->fillForm([
            'name' => 'Summer Sale',
            'code' => 'SUMMER10',
            'start_at' => '2030-06-10 00:00:00',
            'end_at' => '2030-06-17 23:59:59',
            'type_id' => DiscountCodeType::PERCENTAGE->value,
            'deduction' => '10',
            'min_spend' => '20.50',
            'max_claims' => '50',
            ...$overrides,
        ]);
    }
}
