<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Holidays\Tables;

use App\Filament\Resources\Shop\Holidays\HolidayResource;
use App\Filament\Resources\Shop\Holidays\Pages\ListHolidays;
use App\Models\Shop\ShopHoliday;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HolidaysTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itShowsEveryHolidayWhetherPastCurrentOrUpcoming(): void
    {
        $expired = $this->build(ShopHoliday::class)->expired()->create();
        $current = $this->create(ShopHoliday::class);
        $upcoming = $this->build(ShopHoliday::class)->upcoming()->create();

        Livewire::test(ListHolidays::class)->assertCanSeeTableRecords([$expired, $current, $upcoming]);
    }

    #[Test]
    public function itShowsTheNewestHolidaysFirst(): void
    {
        $holidays = $this->create(ShopHoliday::class, 3);

        Livewire::test(ListHolidays::class)
            ->assertCanSeeTableRecords($holidays->reverse()->values(), inOrder: true);
    }

    #[Test]
    #[DataProvider('columns')]
    public function itShowsTheHolidayDates(string $column, string $label): void
    {
        $this->create(ShopHoliday::class);

        Livewire::test(ListHolidays::class)
            ->assertTableColumnExists($column, fn (TextColumn $column): bool => $column->getLabel() === $label && $column->isDate());
    }

    public static function columns(): array
    {
        return [
            'start date' => ['start_date', 'Start Date'],
            'end date' => ['end_date', 'End Date'],
            'ship on' => ['ship_on', 'Ship On'],
        ];
    }

    #[Test]
    public function itLinksEachRowToTheEditPage(): void
    {
        $holiday = $this->create(ShopHoliday::class);

        $this->assertSame(
            HolidayResource::getUrl('edit', ['record' => $holiday]),
            Livewire::test(ListHolidays::class)->instance()->getTable()->getRecordUrl($holiday)
        );
    }

    #[Test]
    public function itCanEditAHolidayThatHasNotEnded(): void
    {
        $holiday = $this->create(ShopHoliday::class);

        Livewire::test(ListHolidays::class)->assertActionVisible(TestAction::make(EditAction::class)->table($holiday));
    }

    #[Test]
    public function itCannotEditAHolidayThatHasEnded(): void
    {
        $holiday = $this->build(ShopHoliday::class)->expired()->create();

        Livewire::test(ListHolidays::class)->assertActionHidden(TestAction::make(EditAction::class)->table($holiday));
    }

    #[Test]
    public function itDoesNotLinkAnEndedHolidayToTheEditPage(): void
    {
        $holiday = $this->build(ShopHoliday::class)->expired()->create();

        $this->assertNull(Livewire::test(ListHolidays::class)->instance()->getTable()->getRecordUrl($holiday));
    }

    #[Test]
    public function itDoesNotOfferADeleteAction(): void
    {
        $holiday = $this->create(ShopHoliday::class);

        Livewire::test(ListHolidays::class)->assertActionDoesNotExist(TestAction::make('delete')->table($holiday));
    }
}
