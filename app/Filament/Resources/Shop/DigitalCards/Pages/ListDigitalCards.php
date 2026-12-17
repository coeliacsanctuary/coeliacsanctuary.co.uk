<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Pages;

use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListDigitalCards extends ListRecords
{
    #[Override]
    protected static string $resource = DigitalCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
