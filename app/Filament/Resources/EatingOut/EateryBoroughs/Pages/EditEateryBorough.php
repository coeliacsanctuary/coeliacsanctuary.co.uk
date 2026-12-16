<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryBoroughs\Pages;

use App\Filament\Resources\EatingOut\EateryBoroughs\EateryBoroughResource;
use App\Filament\Resources\Pages\BaseEditRecord;

class EditEateryBorough extends BaseEditRecord
{
    #[\Override]
    protected static string $resource = EateryBoroughResource::class;
}
