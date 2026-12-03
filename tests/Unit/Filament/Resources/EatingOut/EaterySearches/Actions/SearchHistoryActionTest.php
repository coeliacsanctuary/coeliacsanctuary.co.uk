<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EaterySearches\Actions;

use App\Filament\Resources\EatingOut\EaterySearches\Pages\ListEaterySearches;
use App\Models\EatingOut\EaterySearch;
use App\Models\EatingOut\EaterySearchTerm;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchHistoryActionTest extends TestCase
{
    protected EaterySearchTerm $term;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->term = $this->create(EaterySearchTerm::class, ['term' => 'Crewe']);
    }

    protected function search(string $at, ?EaterySearchTerm $term = null): EaterySearch
    {
        return ($term ?? $this->term)->searches()->create(['created_at' => Carbon::parse($at)]);
    }

    protected function searchHistory(): TestAction
    {
        return TestAction::make('searchHistory')->table($this->term);
    }

    protected function listPage(): Testable
    {
        return Livewire::test(ListEaterySearches::class);
    }

    protected function historyHtml(): string
    {
        return $this->listPage()
            ->mountAction($this->searchHistory())
            ->getMountedActionModalHtml();
    }

    #[Test]
    public function itIsLabelledAndStyledAsASecondaryViewButton(): void
    {
        $this->listPage()
            ->assertActionHasLabel($this->searchHistory(), 'Search History')
            ->assertActionHasIcon($this->searchHistory(), Heroicon::Eye)
            ->assertActionHasColor($this->searchHistory(), 'gray');
    }

    #[Test]
    public function itOpensAReadOnlyModalHeadedWithTheTerm(): void
    {
        $this->listPage()->assertActionExists(
            $this->searchHistory(),
            fn (Action $action): bool => $action->getModalHeading() === 'Crewe'
                && ! $action->getModalSubmitAction() instanceof Action,
        );
    }

    #[Test]
    public function itShowsTheMostRecentSearchesFirst(): void
    {
        $this->search('2026-11-01 09:00:00');
        $this->search('2026-11-20 15:30:00');

        $this->assertMatchesRegularExpression('/20th Nov 2026, 15:30.*1st Nov 2026, 09:00/s', $this->historyHtml());
    }

    #[Test]
    public function itOnlyShowsTheTwentyMostRecentSearches(): void
    {
        $this->search('2026-01-01 08:00:00');

        for ($day = 1; $day <= 20; $day++) {
            $this->search("2026-11-{$day} 12:00:00");
        }

        $html = $this->historyHtml();

        $this->assertStringContainsString('20th Nov 2026, 12:00', $html);
        $this->assertStringContainsString('1st Nov 2026, 12:00', $html);
        $this->assertStringNotContainsString('1st Jan 2026, 08:00', $html);
    }

    #[Test]
    public function itOnlyShowsSearchesForItsOwnTerm(): void
    {
        $this->search('2026-11-20 15:30:00', $this->create(EaterySearchTerm::class));

        $this->assertStringNotContainsString('20th Nov 2026, 15:30', $this->historyHtml());
    }

    #[Test]
    public function itSaysWhenThereAreNoRecordedSearches(): void
    {
        $this->assertStringContainsString('This term has no recorded searches.', $this->historyHtml());
    }
}
