<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\EaterySearchTermsWidget;
use App\Filament\Widgets\Dashboard\SiteSearchTermsWidget;
use App\Filament\Widgets\Dashboard\TravelCardSearchTermsWidget;
use App\Models\EatingOut\EaterySearch;
use App\Models\EatingOut\EaterySearchTerm;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use App\Models\Shop\TravelCardSearchTermHistory;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchTermsWidgetsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
    }

    #[Test]
    public function siteSearchRanksTermsSearchedInThePastWeek(): void
    {
        $popular = $this->create(Search::class, ['term' => 'popular term']);
        $quiet = $this->create(Search::class, ['term' => 'quiet term']);
        $old = $this->create(Search::class, ['term' => 'old term']);

        $this->build(SearchHistory::class)->count(3)->create(['search_id' => $popular->id]);
        $this->create(SearchHistory::class, ['search_id' => $quiet->id]);
        $this->build(SearchHistory::class)->count(5)->create(['search_id' => $old->id, 'created_at' => '2026-10-01 10:00:00']);

        Livewire::test(SiteSearchTermsWidget::class)
            ->assertSeeInOrder(['4 searches, Past Week', 'popular term', '3', 'quiet term', '1'])
            ->assertDontSee('old term');
    }

    #[Test]
    public function siteSearchCanBeFilteredToACustomRange(): void
    {
        $old = $this->create(Search::class, ['term' => 'old term']);

        $this->create(SearchHistory::class, ['search_id' => $old->id, 'created_at' => '2026-10-01 10:00:00']);

        Livewire::test(SiteSearchTermsWidget::class)
            ->set('filters', ['range' => 'custom', 'from' => '2026-09-01', 'to' => '2026-10-31'])
            ->assertSee('old term');
    }

    #[Test]
    public function eatingOutSearchRanksTermsSearchedInThePastWeek(): void
    {
        $term = $this->create(EaterySearchTerm::class, ['term' => 'crewe']);
        $old = $this->create(EaterySearchTerm::class, ['term' => 'nantwich']);

        $term->logSearch();
        $old->logSearch();

        EaterySearch::query()->where('search_term_id', $old->id)->update(['created_at' => '2026-10-01 10:00:00']);

        Livewire::test(EaterySearchTermsWidget::class)
            ->assertSee(['1 searches, Past Week', 'crewe'])
            ->assertDontSee('nantwich');
    }

    #[Test]
    public function travelCardSearchRanksAllTimeHits(): void
    {
        $this->create(TravelCardSearchTermHistory::class, ['term' => 'spain', 'hits' => 50]);
        $this->create(TravelCardSearchTermHistory::class, ['term' => 'italy', 'hits' => 80]);

        Livewire::test(TravelCardSearchTermsWidget::class)
            ->assertSeeInOrder(['130 searches, all time', 'italy', 'spain']);
    }
}
