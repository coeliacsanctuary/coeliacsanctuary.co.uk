<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Categories\Pages;

use App\Filament\Resources\Pages\BaseEditRecord;
use App\Filament\Resources\Shop\Categories\CategoryResource;
use Override;

class EditCategory extends BaseEditRecord
{
    #[Override]
    protected static string $resource = CategoryResource::class;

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
