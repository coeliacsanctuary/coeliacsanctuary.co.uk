<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Search\Searches\Pages;

use App\Filament\Resources\Search\Searches\Pages\ListSearches;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListSearchesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsTheMostRecentlySearchedTermsFirst(): void
    {
        $older = $this->create(Search::class, ['updated_at' => Carbon::now()->subDays(2)]);
        $newer = $this->create(Search::class, ['updated_at' => Carbon::now()]);

        Livewire::test(ListSearches::class)->assertCanSeeTableRecords([$newer, $older], inOrder: true);
    }

    #[Test]
    public function itShowsHowManyTimesEachTermHasBeenSearched(): void
    {
        $search = $this->create(Search::class);

        $this->create(SearchHistory::class, ['search_id' => $search->id]);
        $this->create(SearchHistory::class, ['search_id' => $search->id]);

        Livewire::test(ListSearches::class)->assertTableColumnStateSet('history_count', 2, $search);
    }

    #[Test]
    public function termsCannotBeCreated(): void
    {
        Livewire::test(ListSearches::class)->assertActionDoesNotExist('create');
    }
}
