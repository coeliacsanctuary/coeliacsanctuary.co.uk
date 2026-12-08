<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Holidays\Pages;

use App\Filament\Resources\Shop\Holidays\HolidayResource;
use App\Filament\Resources\Shop\Holidays\Pages\CreateHoliday;
use App\Models\Shop\ShopHoliday;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateHolidayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->travelTo(Carbon::parse('2030-06-01 10:00:00'));

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itCreatesTheHoliday(): void
    {
        $this->fillHoliday()->call('create')->assertHasNoFormErrors();

        $holiday = ShopHoliday::query()->sole();

        $this->assertSame('2030-06-10', $holiday->start_date->toDateString());
        $this->assertSame('2030-06-14', $holiday->end_date->toDateString());
        $this->assertSame('2030-06-15', $holiday->ship_on->toDateString());
    }

    #[Test]
    public function itRedirectsToTheHolidayList(): void
    {
        $this->fillHoliday()->call('create')->assertRedirect(HolidayResource::getUrl('index'));
    }

    protected function fillHoliday(): Testable
    {
        return Livewire::test(CreateHoliday::class)->fillForm([
            'start_date' => '2030-06-10',
            'end_date' => '2030-06-14',
            'ship_on' => '2030-06-15',
        ]);
    }
}
