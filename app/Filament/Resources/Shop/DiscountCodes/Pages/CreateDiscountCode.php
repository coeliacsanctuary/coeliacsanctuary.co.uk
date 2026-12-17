<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DiscountCodes\Pages;

use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateDiscountCode extends CreateRecord
{
    #[Override]
    protected static string $resource = DiscountCodeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl('view');
    }
}
