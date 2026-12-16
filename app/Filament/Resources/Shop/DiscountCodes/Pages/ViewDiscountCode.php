<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DiscountCodes\Pages;

use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Override;

class ViewDiscountCode extends ViewRecord
{
    #[Override]
    protected static string $resource = DiscountCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
