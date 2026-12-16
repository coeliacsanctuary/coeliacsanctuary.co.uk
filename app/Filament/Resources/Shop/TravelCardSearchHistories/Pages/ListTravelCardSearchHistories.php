<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\TravelCardSearchHistories\Pages;

use App\Filament\Resources\Shop\TravelCardSearchHistories\TravelCardSearchHistoryResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListTravelCardSearchHistories extends ListRecords
{
    #[Override]
    protected static string $resource = TravelCardSearchHistoryResource::class;
}
