<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\MassDiscounts\Pages;

use App\Filament\Resources\Shop\MassDiscounts\MassDiscountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListMassDiscounts extends ListRecords
{
    #[Override]
    protected static string $resource = MassDiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
