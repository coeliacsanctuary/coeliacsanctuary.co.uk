<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Search\Searches\SearchResource;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->create(SearchHistory::class, ['search_id' => $this->create(Search::class)->id]);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(SearchResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheSearchList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(SearchResource::getUrl('index'))
            ->assertOk();
    }
}
