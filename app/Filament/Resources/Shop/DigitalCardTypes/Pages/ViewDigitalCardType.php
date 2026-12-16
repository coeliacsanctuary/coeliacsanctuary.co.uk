<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\Pages;

use App\Filament\Resources\Shop\DigitalCardTypes\DigitalCardTypeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Override;

class ViewDigitalCardType extends ViewRecord
{
    #[Override]
    protected static string $resource = DigitalCardTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
