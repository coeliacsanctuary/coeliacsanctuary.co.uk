<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Actions;

use App\Actions\Shop\ShipOrderAction as ShopShipOrderAction;
use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class ShipOrderAction
{
    public static function make(): Action
    {
        return Action::make('shipOrder')
            ->label('Ship Order')
            ->icon(Heroicon::OutlinedTruck)
            ->color('success')
            ->disabled(fn (ShopOrder $record): bool => $record->state_id !== OrderState::READY)
            ->action(function (ShopOrder $record, Component $livewire): void {
                dispatch(fn () => app(ShopShipOrderAction::class)->handle($record));

                $livewire->dispatch('orders-updated');

                Notification::make()
                    ->title('Order queued to be marked as shipped')
                    ->success()
                    ->send();
            });
    }
}
