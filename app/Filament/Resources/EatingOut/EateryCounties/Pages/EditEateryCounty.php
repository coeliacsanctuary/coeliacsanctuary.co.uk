<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryCounties\Pages;

use App\Filament\Resources\EatingOut\EateryCounties\EateryCountyResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditEateryCounty extends BaseEditRecord
{
    #[Override]
    protected static string $resource = EateryCountyResource::class;
}
