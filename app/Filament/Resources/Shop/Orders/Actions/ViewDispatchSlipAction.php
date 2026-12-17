<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Actions;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrder;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ViewDispatchSlipAction
{
    public static function make(): Action
    {
        return Action::make('viewDispatchSlip')
            ->label('View Dispatch Slip')
            ->icon(Heroicon::OutlinedPrinter)
            ->url(fn (ShopOrder $record): string => OrderResource::getUrl('dispatch-slip', ['ids' => $record->id]))
            ->openUrlInNewTab();
    }
}
