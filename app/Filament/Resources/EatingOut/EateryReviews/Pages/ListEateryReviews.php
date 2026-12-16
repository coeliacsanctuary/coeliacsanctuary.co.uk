<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryReviews\Pages;

use App\Filament\Resources\EatingOut\EateryReviews\EateryReviewResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListEateryReviews extends ListRecords
{
    #[Override]
    protected static string $resource = EateryReviewResource::class;
}
