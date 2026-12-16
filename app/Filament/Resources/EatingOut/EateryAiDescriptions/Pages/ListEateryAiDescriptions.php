<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryAiDescriptions\Pages;

use App\Filament\Resources\EatingOut\EateryAiDescriptions\EateryAiDescriptionResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListEateryAiDescriptions extends ListRecords
{
    #[Override]
    protected static string $resource = EateryAiDescriptionResource::class;
}
