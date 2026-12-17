<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryAreas\Pages;

use App\Filament\Resources\EatingOut\EateryAreas\EateryAreaResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditEateryArea extends BaseEditRecord
{
    #[Override]
    protected static string $resource = EateryAreaResource::class;
}
