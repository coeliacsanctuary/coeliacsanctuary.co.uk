<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\Pages;

use App\Filament\Resources\Shop\DigitalCardTypes\DigitalCardTypeResource;
use Filament\Resources\Pages\ListRecords;

class ListDigitalCardTypes extends ListRecords
{
    protected static string $resource = DigitalCardTypeResource::class;
}
