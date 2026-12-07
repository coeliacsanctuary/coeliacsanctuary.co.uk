<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Holidays\Schemas;

use App\Filament\Resources\Shop\Holidays\Pages\CreateHoliday;
use App\Filament\Resources\Shop\Holidays\Pages\EditHoliday;
use App\Models\Shop\ShopHoliday;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HolidayFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->travelTo(Carbon::parse('2030-06-01 10:00:00'));

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itAcceptsACompleteHoliday(): void
    {
        $this->fillCreateForm()->call('create')->assertHasNoFormErrors();
    }

    #[Test]
    #[DataProvider('invalidHolidays')]
    public function itValidatesTheHoliday(array $overrides, array $errors): void
    {
        $this->fillCreateForm($overrides)
            ->call('create')
            ->assertHasFormErrors($errors);

        $this->assertDatabaseEmpty(ShopHoliday::class);
    }

    public static function invalidHolidays(): array
    {
        return [
            '`start_date` is required' => [['start_date' => null], ['start_date' => 'required']],
            '`start_date` cannot be in the past' => [['start_date' => '2030-05-31'], ['start_date' => 'after_or_equal']],
            '`end_date` is required' => [['end_date' => null], ['end_date' => 'required']],
            '`end_date` cannot be before the start date' => [['end_date' => '2030-06-09'], ['end_date' => 'after_or_equal']],
            '`ship_on` is required' => [['ship_on' => null], ['ship_on' => 'required']],
            '`ship_on` cannot be before the end date' => [['ship_on' => '2030-06-13'], ['ship_on' => 'after_or_equal']],
        ];
    }

    #[Test]
    public function itAllowsTheHolidayToStartToday(): void
    {
        $this->fillCreateForm(['start_date' => '2030-06-01'])->call('create')->assertHasNoFormErrors();
    }

    #[Test]
    public function itAllowsTheHolidayToStartAndEndOnTheSameDay(): void
    {
        $this->fillCreateForm(['end_date' => '2030-06-10'])->call('create')->assertHasNoFormErrors();
    }

    #[Test]
    public function itAllowsTheShopToShipOnTheLastDayOfTheHoliday(): void
    {
        $this->fillCreateForm(['ship_on' => '2030-06-14'])->call('create')->assertHasNoFormErrors();
    }

    #[Test]
    public function itDefaultsToAHolidayStartingAndEndingTodayAndShippingTomorrow(): void
    {
        Livewire::test(CreateHoliday::class)->assertSchemaStateSet([
            'start_date' => '2030-06-01',
            'end_date' => '2030-06-01',
            'ship_on' => '2030-06-02',
        ]);
    }

    #[Test]
    public function itMovesTheEndAndShipDatesWithTheStartDate(): void
    {
        Livewire::test(CreateHoliday::class)
            ->fillForm(['start_date' => '2030-06-10'])
            ->assertSchemaStateSet([
                'end_date' => '2030-06-10',
                'ship_on' => '2030-06-11',
            ]);
    }

    #[Test]
    public function itMovesTheShipDateWithTheEndDate(): void
    {
        Livewire::test(CreateHoliday::class)
            ->fillForm(['start_date' => '2030-06-10'])
            ->fillForm(['end_date' => '2030-06-14'])
            ->assertSchemaStateSet(['ship_on' => '2030-06-15']);
    }

    #[Test]
    public function itDoesNotMoveTheOtherDatesWhenEditing(): void
    {
        $holiday = $this->upcomingHoliday();

        $this->editPage($holiday)
            ->fillForm(['start_date' => '2030-06-12'])
            ->fillForm(['end_date' => '2030-06-16'])
            ->assertSchemaStateSet([
                'end_date' => '2030-06-16',
                'ship_on' => '2030-06-15',
            ]);
    }

    #[Test]
    #[DataProvider('pickerMinimums')]
    public function itStopsEachDateBeingPickedBeforeTheOneBeforeIt(string $field, string $minimum): void
    {
        $component = Livewire::test(CreateHoliday::class)
            ->fillForm(['start_date' => '2030-06-10'])
            ->fillForm(['end_date' => '2030-06-14'])
            ->instance()
            ->form
            ->getFlatComponents(withHidden: true)[$field];

        $this->assertInstanceOf(DatePicker::class, $component);
        $this->assertSame($minimum, Carbon::parse($component->getMinDate())->toDateString());
    }

    public static function pickerMinimums(): array
    {
        return [
            '`start_date` from today' => ['start_date', '2030-06-01'],
            '`end_date` from the start date' => ['end_date', '2030-06-10'],
            '`ship_on` from the end date' => ['ship_on', '2030-06-14'],
        ];
    }

    #[Test]
    public function itLeavesTheStartDateEditableBeforeTheHolidayStarts(): void
    {
        $this->editPage($this->upcomingHoliday())
            ->assertSchemaComponentExists(
                'start_date',
                checkComponentUsing: fn (DatePicker $component): bool => ! $component->isDisabled(),
            );
    }

    #[Test]
    public function itLocksTheStartDateOnceTheHolidayHasStarted(): void
    {
        $this->editPage($this->startedHoliday())
            ->assertSchemaComponentExists(
                'start_date',
                checkComponentUsing: fn (DatePicker $component): bool => $component->isDisabled(),
            );
    }

    #[Test]
    public function itRejectsMovingAnUpcomingHolidaysStartDateIntoThePast(): void
    {
        $this->editPage($this->upcomingHoliday())
            ->fillForm(['start_date' => '2030-05-31'])
            ->call('save')
            ->assertHasFormErrors(['start_date' => 'after_or_equal']);
    }

    #[Test]
    public function itSavesAHolidayThatHasAlreadyStarted(): void
    {
        $holiday = $this->startedHoliday();

        $this->editPage($holiday)
            ->fillForm(['end_date' => '2030-06-05', 'ship_on' => '2030-06-06'])
            ->call('save')
            ->assertHasNoFormErrors();

        $holiday->refresh();

        $this->assertSame('2030-05-28', $holiday->start_date->toDateString());
        $this->assertSame('2030-06-05', $holiday->end_date->toDateString());
        $this->assertSame('2030-06-06', $holiday->ship_on->toDateString());
    }

    protected function upcomingHoliday(): ShopHoliday
    {
        return $this->create(ShopHoliday::class, [
            'start_date' => '2030-06-10',
            'end_date' => '2030-06-14',
            'ship_on' => '2030-06-15',
        ]);
    }

    protected function startedHoliday(): ShopHoliday
    {
        return $this->create(ShopHoliday::class, [
            'start_date' => '2030-05-28',
            'end_date' => '2030-06-03',
            'ship_on' => '2030-06-04',
        ]);
    }

    protected function editPage(ShopHoliday $holiday): Testable
    {
        return Livewire::test(EditHoliday::class, ['record' => $holiday->getRouteKey()]);
    }

    protected function fillCreateForm(array $overrides = []): Testable
    {
        return Livewire::test(CreateHoliday::class)
            ->fillForm([
                'start_date' => '2030-06-10',
                'end_date' => '2030-06-14',
                'ship_on' => '2030-06-15',
                ...$overrides,
            ]);
    }
}
