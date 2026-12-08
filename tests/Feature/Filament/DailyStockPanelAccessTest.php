<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Actions\Shop\GetDailyStockAction;
use App\Filament\Pages\DailyStock;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DailyStockPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(DailyStock::getUrl())->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheDailyStockPage(): void
    {
        $this->expectAction(GetDailyStockAction::class, return: collect());

        $this->actingAs($this->create(User::class))
            ->get(DailyStock::getUrl())
            ->assertOk();
    }
}
