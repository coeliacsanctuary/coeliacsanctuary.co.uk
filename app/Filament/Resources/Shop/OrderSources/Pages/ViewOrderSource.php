<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderSources\Pages;

use App\Filament\Resources\Shop\OrderSources\OrderSourceResource;
use App\Filament\Resources\Shop\OrderSources\Widgets\OtherAnswersWidget;
use App\Models\Shop\ShopSource;
use Filament\Resources\Pages\ViewRecord;
use Override;

class ViewOrderSource extends ViewRecord
{
    #[Override]
    protected static string $resource = OrderSourceResource::class;

    protected function getFooterWidgets(): array
    {
        /** @var ShopSource $record */
        $record = $this->getRecord();

        if ($record->source !== 'Other') {
            return [];
        }

        return [
            OtherAnswersWidget::class,
        ];
    }
}
