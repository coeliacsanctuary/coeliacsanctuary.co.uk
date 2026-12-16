<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Pages;

use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateDigitalCard extends CreateRecord
{
    #[Override]
    protected static string $resource = DigitalCardResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl('view');
    }
}
