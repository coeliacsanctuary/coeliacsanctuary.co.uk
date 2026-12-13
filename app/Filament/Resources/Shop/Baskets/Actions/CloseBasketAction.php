<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets\Actions;

use App\Actions\Shop\CloseBasketAction as ShopCloseBasketAction;
use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class CloseBasketAction
{
    public static function make(): Action
    {
        return Action::make('closeBasket')
            ->label('Close Basket')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (ShopOrder $record): bool => $record->state_id === OrderState::BASKET)
            ->action(function (ShopOrder $record): void {
                self::queue($record);

                Notification::make()
                    ->title('Basket close queued')
                    ->success()
                    ->send();
            });
    }

    public static function makeBulk(): BulkAction
    {
        return BulkAction::make('closeBasket')
            ->label('Close Baskets')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                /** @var Collection<int, ShopOrder> $records */
                $records->each(fn (ShopOrder $order) => self::queue($order));

                Notification::make()
                    ->title('Basket closes queued')
                    ->success()
                    ->send();
            });
    }

    protected static function queue(ShopOrder $order): void
    {
        if ($order->state_id !== OrderState::BASKET) {
            return;
        }

        dispatch(function () use ($order): void {
            $order->load(['items', 'items.variant']);

            app(ShopCloseBasketAction::class)->handle($order);
        });
    }
}
