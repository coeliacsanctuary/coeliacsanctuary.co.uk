<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\PostagePrices\Pages;

use App\Filament\Resources\Shop\PostagePrices\PostagePriceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Override;

class ViewPostagePrice extends ViewRecord
{
    #[Override]
    protected static string $resource = PostagePriceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
