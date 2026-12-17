<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\Actions\CreateTravelCardFullSetAction;
use App\Filament\Resources\Shop\Products\ProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListProducts extends ListRecords
{
    #[Override]
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateTravelCardFullSetAction::make(),
            CreateAction::make(),
        ];
    }
}
