<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\Pages;

use App\Filament\Resources\Shop\DigitalCardTypes\DigitalCardTypeResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListDigitalCardTypes extends ListRecords
{
    #[Override]
    protected static string $resource = DigitalCardTypeResource::class;
}
