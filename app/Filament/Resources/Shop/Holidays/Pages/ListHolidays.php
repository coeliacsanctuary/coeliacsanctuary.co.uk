<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Holidays\Pages;

use App\Filament\Resources\Shop\Holidays\HolidayResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListHolidays extends ListRecords
{
    #[Override]
    protected static string $resource = HolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
