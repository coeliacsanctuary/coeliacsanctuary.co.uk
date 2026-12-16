<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EaterySuggestedEdits\Pages;

use App\Filament\Resources\EatingOut\EaterySuggestedEdits\EaterySuggestedEditResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListEaterySuggestedEdits extends ListRecords
{
    #[Override]
    protected static string $resource = EaterySuggestedEditResource::class;
}
