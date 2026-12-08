<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Holidays;

use App\Filament\Resources\Shop\Holidays\HolidayResource;
use App\Models\Shop\ShopHoliday;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HolidayResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itIsForShopHolidays(): void
    {
        $this->assertSame(ShopHoliday::class, HolidayResource::getModel());
    }

    #[Test]
    public function itIsLabelledAsAHoliday(): void
    {
        $this->assertSame('Holiday', HolidayResource::getModelLabel());
    }

    #[Test]
    public function itTitlesRecordsByTheirStartAndEndDates(): void
    {
        $holiday = $this->create(ShopHoliday::class, [
            'start_date' => '2030-06-01',
            'end_date' => '2030-06-14',
            'ship_on' => '2030-06-15',
        ]);

        $this->assertSame('1st Jun 2030 - 14th Jun 2030', HolidayResource::getRecordTitle($holiday));
    }

    #[Test]
    public function itFallsBackToTheModelLabelWithoutARecord(): void
    {
        $this->assertSame('Holiday', HolidayResource::getRecordTitle(null));
    }

    #[Test]
    #[DataProvider('editableHolidays')]
    public function itOnlyAllowsHolidaysThatHaveNotEndedToBeEdited(string $endDate, bool $canEdit): void
    {
        $this->travelTo(Carbon::parse('2030-06-14 10:00:00'));

        $holiday = $this->create(ShopHoliday::class, [
            'start_date' => '2030-06-01',
            'end_date' => $endDate,
            'ship_on' => Carbon::parse($endDate)->addDay(),
        ]);

        $this->assertSame($canEdit, HolidayResource::canEdit($holiday));
    }

    public static function editableHolidays(): array
    {
        return [
            'ends in the future' => ['2030-06-20', true],
            'ends today' => ['2030-06-14', true],
            'ended yesterday' => ['2030-06-13', false],
        ];
    }

    #[Test]
    public function itRegistersTheListCreateAndEditPages(): void
    {
        $this->assertSame(['index', 'create', 'edit'], array_keys(HolidayResource::getPages()));
    }
}
