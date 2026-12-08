<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\Holidays\HolidayResource;
use App\Models\Shop\ShopHoliday;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HolidayPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(HolidayResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheHolidayList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(HolidayResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenTheHolidayCreatePage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(HolidayResource::getUrl('create'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanEditAHolidayThatHasNotEnded(): void
    {
        $holiday = $this->build(ShopHoliday::class)->upcoming()->create();

        $this->actingAs($this->create(User::class))
            ->get(HolidayResource::getUrl('edit', ['record' => $holiday]))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCannotEditAHolidayThatHasEnded(): void
    {
        $holiday = $this->build(ShopHoliday::class)->expired()->create();

        $this->actingAs($this->create(User::class))
            ->get(HolidayResource::getUrl('edit', ['record' => $holiday]))
            ->assertForbidden();
    }
}
