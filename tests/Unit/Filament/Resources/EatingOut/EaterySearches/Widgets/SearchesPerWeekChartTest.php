<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EaterySearches\Widgets;

use App\Filament\Resources\EatingOut\EaterySearches\Widgets\SearchesPerWeekChart;
use App\Models\EatingOut\EaterySearch;
use App\Models\EatingOut\EaterySearchTerm;
use Carbon\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class SearchesPerWeekChartTest extends TestCase
{
    protected EaterySearchTerm $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));

        $this->term = $this->create(EaterySearchTerm::class);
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
        $this->search('2026-11-23 09:00:00');
        $this->search('2026-11-25 10:00:00');
        $this->search('2026-11-29 23:00:00');
        $this->search('2026-11-16 12:00:00');

        $data = $this->chartData();

        $this->assertSame(1, $data['datasets'][0]['data'][51]);
        $this->assertSame(3, $data['datasets'][0]['data'][52]);
    }

    #[Test]
    public function itFillsWeeksWithNoSearchesWithZero(): void
    {
        $this->search('2026-11-25 10:00:00');

        $data = $this->chartData();

        $this->assertSame(0, $data['datasets'][0]['data'][0]);
        $this->assertSame(1, $data['datasets'][0]['data'][52]);
    }

    #[Test]
    public function itIgnoresSearchesOlderThanAYear(): void
    {
        $this->search('2025-11-01 12:00:00');

        $this->assertSame(0, array_sum($this->chartData()['datasets'][0]['data']));
    }

    #[Test]
    public function itOnlyCountsSearchesForItsOwnTerm(): void
    {
        $this->search('2026-11-25 10:00:00', $this->create(EaterySearchTerm::class));

        $this->assertSame(0, array_sum($this->chartData()['datasets'][0]['data']));
    }

    protected function search(string $at, ?EaterySearchTerm $term = null): EaterySearch
    {
        return ($term ?? $this->term)->searches()->create(['created_at' => Carbon::parse($at)]);
    }

    /** @return array{datasets: array<int, array{label: string, data: array<int, int>}>, labels: array<int, string>} */
    protected function chartData(): array
    {
        $chart = Livewire::test(SearchesPerWeekChart::class, ['record' => $this->term])->instance();

        $this->assertInstanceOf(SearchesPerWeekChart::class, $chart);

        return new ReflectionMethod($chart, 'getData')->invoke($chart);
    }
}
