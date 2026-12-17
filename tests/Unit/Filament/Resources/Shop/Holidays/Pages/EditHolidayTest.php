<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Holidays\Pages;

use App\Filament\Resources\Shop\Holidays\HolidayResource;
use App\Filament\Resources\Shop\Holidays\Pages\EditHoliday;
use App\Models\Shop\ShopHoliday;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EditHolidayTest extends TestCase
{
    protected ShopHoliday $holiday;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->travelTo(Carbon::parse('2030-06-01 10:00:00'));

        $this->actingAs($this->create(User::class));

        $this->holiday = $this->create(ShopHoliday::class, [
            'start_date' => '2030-06-10',
            'end_date' => '2030-06-14',
            'ship_on' => '2030-06-15',
        ]);
    }

    #[Test]
    public function itFillsTheHolidayDates(): void
    {
        $this->editPage()->assertSchemaStateSet([
            'start_date' => '2030-06-10',
            'end_date' => '2030-06-14',
            'ship_on' => '2030-06-15',
        ]);
    }

    #[Test]
    public function itUpdatesTheHoliday(): void
    {
        $this->editPage()
            ->fillForm(['start_date' => '2030-06-12', 'end_date' => '2030-06-20', 'ship_on' => '2030-06-22'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->holiday->refresh();

        $this->assertSame('2030-06-12', $this->holiday->start_date->toDateString());
        $this->assertSame('2030-06-20', $this->holiday->end_date->toDateString());
        $this->assertSame('2030-06-22', $this->holiday->ship_on->toDateString());
    }

    #[Test]
    public function itRedirectsToTheHolidayList(): void
    {
        $this->editPage()->call('save')->assertRedirect(HolidayResource::getUrl('index'));
    }

    #[Test]
    public function itCanSaveAndContinueEditing(): void
    {
        $this->editPage()
            ->call('saveAndContinueEditing')
            ->assertRedirect(HolidayResource::getUrl('edit', ['record' => $this->holiday]));
    }

    #[Test]
    public function itDoesNotOfferADeleteAction(): void
    {
        $this->editPage()->assertActionDoesNotExist(TestAction::make('delete'));
    }

    protected function editPage(): Testable
    {
        return Livewire::test(EditHoliday::class, ['record' => $this->holiday->getRouteKey()]);
    }
}
