<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Holidays\Pages;

use App\Filament\Resources\Shop\Holidays\HolidayResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateHoliday extends CreateRecord
{
    #[Override]
    protected static string $resource = HolidayResource::class;
}
