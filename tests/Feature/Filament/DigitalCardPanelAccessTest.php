<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Models\Shop\ShopDigitalCard;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DigitalCardPanelAccessTest extends TestCase
{
    protected ShopDigitalCard $card;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Bus::fake();

        $this->card = $this->create(ShopDigitalCard::class);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(DigitalCardResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheDigitalCardList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(DigitalCardResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenTheDigitalCardPage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(DigitalCardResource::getUrl('view', ['record' => $this->card]))
            ->assertOk();
    }
}
