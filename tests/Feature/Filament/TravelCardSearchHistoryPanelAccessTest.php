<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\TravelCardSearchHistories\TravelCardSearchHistoryResource;
use App\Models\Shop\TravelCardSearchTermHistory;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TravelCardSearchHistoryPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->create(TravelCardSearchTermHistory::class);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(TravelCardSearchHistoryResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheSearchHistoryList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(TravelCardSearchHistoryResource::getUrl('index'))
            ->assertOk();
    }
}
