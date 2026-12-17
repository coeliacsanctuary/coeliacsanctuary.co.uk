<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Pages;

use App\Filament\Resources\Pages\BaseEditRecord;
use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use Override;

class EditDigitalCard extends BaseEditRecord
{
    #[Override]
    protected static string $resource = DigitalCardResource::class;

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
