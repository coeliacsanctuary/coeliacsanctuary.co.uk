<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Search\Searches\Widgets;

use App\Filament\Resources\Search\Searches\Widgets\SearchesPerWeekChart;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use Carbon\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class SearchesPerWeekChartTest extends TestCase
{
    protected Search $search;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));

        $this->search = $this->create(Search::class);
    }

    #[Test]
    public function itReturnsADataPointForEveryWeekInThePastYear(): void
    {
        $data = $this->chartData();

        $this->assertCount(53, $data['labels']);
        $this->assertCount(53, $data['datasets'][0]['data']);
        $this->assertSame('24/11/25', $data['labels'][0]);
        $this->assertSame('23/11/26', $data['labels'][52]);
    }

    #[Test]
    public function itCountsTheSearchesInEachWeek(): void
    {
        $this->history('2026-11-23 09:00:00');
        $this->history('2026-11-25 10:00:00');
        $this->history('2026-11-29 23:00:00');
        $this->history('2026-11-16 12:00:00');

        $data = $this->chartData();

        $this->assertSame(1, $data['datasets'][0]['data'][51]);
        $this->assertSame(3, $data['datasets'][0]['data'][52]);
    }

    #[Test]
    public function itFillsWeeksWithNoSearchesWithZero(): void
    {
        $this->history('2026-11-25 10:00:00');

        $data = $this->chartData();

        $this->assertSame(0, $data['datasets'][0]['data'][0]);
        $this->assertSame(1, $data['datasets'][0]['data'][52]);
    }

    #[Test]
    public function itIgnoresSearchesOlderThanAYear(): void
    {
        $this->history('2025-11-01 12:00:00');

        $this->assertSame(0, array_sum($this->chartData()['datasets'][0]['data']));
    }

    #[Test]
    public function itOnlyCountsSearchesForItsOwnTerm(): void
    {
        $this->history('2026-11-25 10:00:00', $this->create(Search::class));

        $this->assertSame(0, array_sum($this->chartData()['datasets'][0]['data']));
    }

    protected function history(string $at, ?Search $search = null): SearchHistory
    {
        return $this->create(SearchHistory::class, [
            'search_id' => ($search ?? $this->search)->id,
            'created_at' => Carbon::parse($at),
        ]);
    }

    /** @return array{datasets: array<int, array{label: string, data: array<int, int>}>, labels: array<int, string>} */
    protected function chartData(): array
    {
        $chart = Livewire::test(SearchesPerWeekChart::class, ['record' => $this->search])->instance();

        $this->assertInstanceOf(SearchesPerWeekChart::class, $chart);

        return new ReflectionMethod($chart, 'getData')->invoke($chart);
    }
}
