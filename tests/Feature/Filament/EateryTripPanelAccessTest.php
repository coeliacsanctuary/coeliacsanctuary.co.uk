<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\EatingOut\EateryTrips\EateryTripResource;
use App\Models\EatingOut\EateryTrip;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EateryTripPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->create(EateryTrip::class);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(EateryTripResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheTripList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(EateryTripResource::getUrl('index'))
            ->assertOk();
    }
}
