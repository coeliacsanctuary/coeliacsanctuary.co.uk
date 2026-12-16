<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryRecommendations\Pages;

use App\Filament\Resources\EatingOut\EateryRecommendations\EateryRecommendationResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListEateryRecommendations extends ListRecords
{
    #[Override]
    protected static string $resource = EateryRecommendationResource::class;
}
