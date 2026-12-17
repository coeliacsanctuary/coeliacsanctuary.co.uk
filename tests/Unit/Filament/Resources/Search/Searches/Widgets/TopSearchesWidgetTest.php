<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Search\Searches\Widgets;

use App\Filament\Resources\Search\Searches\Widgets\TopSearchesWidget;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TopSearchesWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));
    }

    #[Test]
    public function itOrdersTermsBySearchesInTheLastThirtyDays(): void
    {
        $less = $this->searchedTimes(1);
        $more = $this->searchedTimes(3);

        Livewire::test(TopSearchesWidget::class)
            ->assertCanSeeTableRecords([$more, $less], inOrder: true)
            ->assertTableColumnStateSet('history_count', 3, $more);
    }

    #[Test]
    public function itIgnoresSearchesOlderThanThirtyDays(): void
    {
        $old = $this->searchedTimes(5, Carbon::parse('2026-10-20 12:00:00'));

        Livewire::test(TopSearchesWidget::class)->assertCanNotSeeTableRecords([$old]);
    }

    #[Test]
    public function itOnlyShowsTheTopTen(): void
    {
        $top = collect(range(1, 10))->map(fn (): Search => $this->searchedTimes(2));
        $eleventh = $this->searchedTimes(1);

        Livewire::test(TopSearchesWidget::class)
            ->assertCanSeeTableRecords($top)
            ->assertCanNotSeeTableRecords([$eleventh]);
    }

    protected function searchedTimes(int $times, ?Carbon $at = null): Search
    {
        $search = $this->create(Search::class);

        foreach (range(1, $times) as $ignored) {
            $this->create(SearchHistory::class, ['search_id' => $search->id, 'created_at' => $at ?? Carbon::now()]);
        }

        return $search;
    }
}
