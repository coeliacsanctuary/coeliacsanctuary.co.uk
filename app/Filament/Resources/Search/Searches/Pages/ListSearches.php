<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Pages;

use App\Filament\Resources\Search\Searches\SearchResource;
use App\Filament\Resources\Search\Searches\Widgets\TopSearchesWidget;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListSearches extends ListRecords
{
    #[Override]
    protected static string $resource = SearchResource::class;

    /** @return array<int, class-string> */
    protected function getHeaderWidgets(): array
    {
        return [
            TopSearchesWidget::class,
        ];
    }
}
