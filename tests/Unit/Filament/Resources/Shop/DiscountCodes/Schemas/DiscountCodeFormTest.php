<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes\Schemas;

use App\Enums\Shop\DiscountCodeType;
use App\Filament\Resources\Shop\DiscountCodes\Pages\CreateDiscountCode;
use App\Filament\Resources\Shop\DiscountCodes\Pages\EditDiscountCode;
use App\Models\Shop\ShopDiscountCode;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountCodeFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->travelTo(Carbon::parse('2030-06-01 10:00:00'));

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itAcceptsACompleteDiscountCode(): void
    {
        $this->fillCreateForm()->call('create')->assertHasNoFormErrors();
    }

    #[Test]
    #[DataProvider('invalidDiscountCodes')]
    public function itValidatesTheDiscountCode(array $overrides, array $errors): void
    {
        $this->fillCreateForm($overrides)
            ->call('create')
            ->assertHasFormErrors($errors);

        $this->assertDatabaseEmpty(ShopDiscountCode::class);
    }

    public static function invalidDiscountCodes(): array
    {
        return [
            '`name` is required' => [['name' => ''], ['name' => 'required']],
            '`code` is required' => [['code' => ''], ['code' => 'required']],
            '`start_at` is required' => [['start_at' => null], ['start_at' => 'required']],
            '`start_at` cannot be in the past' => [['start_at' => '2030-05-31 00:00:00'], ['start_at' => 'after_or_equal']],
            '`end_at` is required' => [['end_at' => null], ['end_at' => 'required']],
            '`end_at` must be after the start' => [['end_at' => '2030-06-09 23:59:59'], ['end_at' => 'after']],
            '`type_id` is required' => [['type_id' => null], ['type_id' => 'required']],
            '`deduction` is required' => [['deduction' => ''], ['deduction' => 'required']],
            'a percentage `deduction` must be a whole number' => [['deduction' => '10.5'], ['deduction' => 'integer']],
            'a percentage `deduction` must be at least 1' => [['deduction' => '0'], ['deduction' => 'min']],
            'a percentage `deduction` cannot be over 100' => [['deduction' => '101'], ['deduction' => 'max']],
            'a money `deduction` must be at least 1p' => [['type_id' => DiscountCodeType::MONEY->value, 'deduction' => '0'], ['deduction' => 'min']],
            '`min_spend` is required' => [['min_spend' => ''], ['min_spend' => 'required']],
            '`min_spend` cannot be negative' => [['min_spend' => '-1'], ['min_spend' => 'min']],
            '`max_claims` is required' => [['max_claims' => ''], ['max_claims' => 'required']],
            '`max_claims` must be a whole number' => [['max_claims' => '1.5'], ['max_claims' => 'integer']],
            '`max_claims` cannot be negative' => [['max_claims' => '-1'], ['max_claims' => 'min']],
        ];
    }

    #[Test]
    public function itRejectsACodeAnotherDiscountCodeAlreadyUses(): void
    {
        $this->create(ShopDiscountCode::class, ['code' => 'SUMMER10']);

        $this->fillCreateForm()->call('create')->assertHasFormErrors(['code' => 'unique']);
    }

    #[Test]
    public function itAllowsADiscountCodeToKeepItsOwnCode(): void
    {
        $this->editPage($this->upcomingDiscountCode())->call('save')->assertHasNoFormErrors();
    }

    #[Test]
    public function itAllowsAMoneyDeductionWithPence(): void
    {
        $this->fillCreateForm(['type_id' => DiscountCodeType::MONEY->value, 'deduction' => '2.50'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    #[Test]
    public function itAllowsTheDiscountCodeToStartToday(): void
    {
        $this->fillCreateForm(['start_at' => '2030-06-01 00:00:00'])->call('create')->assertHasNoFormErrors();
    }

    #[Test]
    public function itDefaultsToAWeekLongPercentageCodeStartingTodayWithNoLimits(): void
    {
        Livewire::test(CreateDiscountCode::class)->assertSchemaStateSet([
            'start_at' => '2030-06-01 00:00:00',
            'end_at' => '2030-06-08 23:59:59',
            'type_id' => DiscountCodeType::PERCENTAGE->value,
            'min_spend' => '0.00',
            'max_claims' => 0,
        ]);
    }

    #[Test]
    public function itMovesTheEndDateWithTheStartDate(): void
    {
        Livewire::test(CreateDiscountCode::class)
            ->fillForm(['start_at' => '2030-06-10 00:00:00'])
            ->assertSchemaStateSet(['end_at' => '2030-06-17 23:59:59']);
    }

    #[Test]
    public function itDoesNotMoveTheEndDateWhenEditing(): void
    {
        $this->editPage($this->upcomingDiscountCode())
            ->fillForm(['start_at' => '2030-06-12 00:00:00'])
            ->assertSchemaStateSet(['end_at' => '2030-06-17 23:59:59']);
    }

    #[Test]
    #[DataProvider('pickerMinimums')]
    public function itStopsEachDateBeingPickedTooEarly(string $field, string $minimum): void
    {
        $component = Livewire::test(CreateDiscountCode::class)
            ->fillForm(['start_at' => '2030-06-10 00:00:00'])
            ->instance()
            ->form
            ->getFlatComponents(withHidden: true)[$field];

        $this->assertInstanceOf(DateTimePicker::class, $component);
        $this->assertSame($minimum, Carbon::parse($component->getMinDate())->toDateString());
    }

    public static function pickerMinimums(): array
    {
        return [
            '`start_at` from today' => ['start_at', '2030-06-01'],
            '`end_at` from the start date' => ['end_at', '2030-06-10'],
        ];
    }

    #[Test]
    #[DataProvider('deductionAffixes')]
    public function itShowsTheDeductionAsAPercentageOrMoney(DiscountCodeType $type, ?string $prefix, ?string $suffix): void
    {
        Livewire::test(CreateDiscountCode::class)
            ->fillForm(['type_id' => $type->value])
            ->assertSchemaComponentExists(
                'deduction',
                checkComponentUsing: fn (TextInput $component): bool => $component->getPrefixLabel() === $prefix && $component->getSuffixLabel() === $suffix,
            );
    }

    public static function deductionAffixes(): array
    {
        return [
            'percentage' => [DiscountCodeType::PERCENTAGE, null, '%'],
            'money' => [DiscountCodeType::MONEY, '£', null],
        ];
    }

    #[Test]
    public function itShowsASavedMoneyDeductionAndMinSpendInPounds(): void
    {
        $discountCode = $this->build(ShopDiscountCode::class)->moneyDiscount()->create([
            'deduction' => 550,
            'min_spend' => 2000,
        ]);

        $this->editPage($discountCode)->assertSchemaStateSet([
            'deduction' => '5.50',
            'min_spend' => '20.00',
        ]);
    }

    #[Test]
    public function itShowsASavedPercentageDeductionAsIs(): void
    {
        $discountCode = $this->build(ShopDiscountCode::class)->percentageDiscount()->create(['deduction' => 15]);

        $this->editPage($discountCode)->assertSchemaStateSet(['deduction' => 15]);
    }

    #[Test]
    public function itLeavesTheStartDateEditableBeforeTheCodeStarts(): void
    {
        $this->editPage($this->upcomingDiscountCode())
            ->assertSchemaComponentExists(
                'start_at',
                checkComponentUsing: fn (DateTimePicker $component): bool => ! $component->isDisabled(),
            );
    }

    #[Test]
    public function itLocksTheStartDateOnceTheCodeHasStarted(): void
    {
        $this->editPage($this->startedDiscountCode())
            ->assertSchemaComponentExists(
                'start_at',
                checkComponentUsing: fn (DateTimePicker $component): bool => $component->isDisabled(),
            );
    }

    #[Test]
    public function itRejectsMovingAnUpcomingCodesStartDateIntoThePast(): void
    {
        $this->editPage($this->upcomingDiscountCode())
            ->fillForm(['start_at' => '2030-05-31 00:00:00'])
            ->call('save')
            ->assertHasFormErrors(['start_at' => 'after_or_equal']);
    }

    #[Test]
    public function itSavesACodeThatHasAlreadyStarted(): void
    {
        $discountCode = $this->startedDiscountCode();

        $this->editPage($discountCode)
            ->fillForm(['end_at' => '2030-06-20 23:59:59'])
            ->call('save')
            ->assertHasNoFormErrors();

        $discountCode->refresh();

        $this->assertSame('2030-05-28 00:00:00', $discountCode->start_at->toDateTimeString());
        $this->assertSame('2030-06-20 23:59:59', $discountCode->end_at->toDateTimeString());
    }

    protected function upcomingDiscountCode(): ShopDiscountCode
    {
        return $this->create(ShopDiscountCode::class, [
            'start_at' => '2030-06-10 00:00:00',
            'end_at' => '2030-06-17 23:59:59',
        ]);
    }

    protected function startedDiscountCode(): ShopDiscountCode
    {
        return $this->create(ShopDiscountCode::class, [
            'start_at' => '2030-05-28 00:00:00',
            'end_at' => '2030-06-04 23:59:59',
        ]);
    }

    protected function editPage(ShopDiscountCode $discountCode): Testable
    {
        return Livewire::test(EditDiscountCode::class, ['record' => $discountCode->getRouteKey()]);
    }

    protected function fillCreateForm(array $overrides = []): Testable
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
