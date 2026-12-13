<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Holidays\Pages;

use App\Filament\Resources\Pages\BaseEditRecord;
use App\Filament\Resources\Shop\Holidays\HolidayResource;

class EditHoliday extends BaseEditRecord
{
    protected static string $resource = HolidayResource::class;
}
