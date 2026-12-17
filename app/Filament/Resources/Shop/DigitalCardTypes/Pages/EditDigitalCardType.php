<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\Pages;

use App\Filament\Resources\Pages\BaseEditRecord;
use App\Filament\Resources\Shop\DigitalCardTypes\DigitalCardTypeResource;
use Override;

class EditDigitalCardType extends BaseEditRecord
{
    #[Override]
    protected static string $resource = DigitalCardTypeResource::class;

    public function getRelationManagers(): array
    {
        return [];
    }

    protected function getRedirectUrl(): ?string
    {
        if ($this->shouldReturnToEditPageAfterSaving) {
            return parent::getRedirectUrl();
        }

        return $this->getResourceUrl('view');
    }
}
