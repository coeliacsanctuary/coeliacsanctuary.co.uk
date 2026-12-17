<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Dto\DateRangeDto;
use App\Filament\Widgets\Dashboard\Concerns\InteractsWithDateRange;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Override;

abstract class SearchTermsWidget extends Widget implements HasSchemas
{
    use InteractsWithDateRange;
    use InteractsWithSchemas;

    /** @var array<string, mixed>|null */
    public ?array $filters = [];

    #[Override]
    protected string $view = 'filament.widgets.dashboard.search-terms';

    #[Override]
    protected int|string|array $columnSpan = ['default' => 1, 'lg' => 2];

    protected string $defaultDateRange = 'last7';

    abstract protected function heading(): string;

    /** @return Collection<int, object{term: string, searches: int}> */
    abstract protected function topTerms(DateRangeDto $range): Collection;

    abstract protected function totalSearches(DateRangeDto $range): int;

    public function mount(): void
    {
        $this->getSchema('filtersForm')?->fill();
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components($this->dateRangeComponents())
            ->statePath('filters')
            ->live();
    }

    /** @return array{heading: string, description: string, terms: Collection<int, object{term: string, searches: int}>, filterable: bool} */
    protected function getViewData(): array
    {
        $range = $this->dateRange();

        return [
            'heading' => $this->heading(),
            'description' => number_format($this->totalSearches($range)) . " searches, {$range->label}",
            'terms' => $this->topTerms($range),
            'filterable' => true,
        ];
    }
}
