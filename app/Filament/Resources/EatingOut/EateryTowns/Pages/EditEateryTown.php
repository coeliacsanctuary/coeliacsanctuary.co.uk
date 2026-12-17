<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryTowns\Pages;

use App\Filament\Resources\EatingOut\EateryTowns\EateryTownResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditEateryTown extends BaseEditRecord
{
    #[Override]
    protected static string $resource = EateryTownResource::class;
}
