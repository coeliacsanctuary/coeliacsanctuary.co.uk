<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\EatingOut\EaterySearches\EaterySearchResource;
use App\Models\EatingOut\EaterySearchTerm;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EaterySearchPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->create(EaterySearchTerm::class)->logSearch();
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(EaterySearchResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheSearchList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(EaterySearchResource::getUrl('index'))
            ->assertOk();
    }
}
