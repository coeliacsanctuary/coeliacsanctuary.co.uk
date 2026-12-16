<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EaterySearches\Pages;

use App\Filament\Resources\EatingOut\EaterySearches\EaterySearchResource;
use Filament\Resources\Pages\ListRecords;

class ListEaterySearches extends ListRecords
{
    #[\Override]
    protected static string $resource = EaterySearchResource::class;
}
