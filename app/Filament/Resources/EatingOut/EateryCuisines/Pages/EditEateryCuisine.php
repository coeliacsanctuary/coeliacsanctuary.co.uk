<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryCuisines\Pages;

use App\Filament\Resources\EatingOut\EateryCuisines\EateryCuisineResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditEateryCuisine extends BaseEditRecord
{
    #[Override]
    protected static string $resource = EateryCuisineResource::class;
}
