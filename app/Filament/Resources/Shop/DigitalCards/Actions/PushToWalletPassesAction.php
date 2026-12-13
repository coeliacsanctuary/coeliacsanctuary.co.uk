<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Actions;

use App\Actions\Shop\MyTravelCards\SyncAppleWalletPassesForDigitalCardAction;
use App\Actions\Shop\MyTravelCards\SyncGoogleWalletClassAction;
use App\Models\Shop\ShopDigitalCard;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class PushToWalletPassesAction
{
    public static function make(): Action
    {
        return Action::make('pushToWalletPasses')
            ->label('Push content to wallet passes')
            ->icon(Heroicon::OutlinedWallet)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('This will push the current card content to every Apple Wallet pass already issued for it, and update the Google Wallet class. Are you sure?')
            ->modalSubmitActionLabel('Push to passes')
            ->action(function (ShopDigitalCard $record): void {
                self::queue($record);

                self::notify();
            });
    }

    public static function makeBulk(): BulkAction
    {
        return BulkAction::make('pushToWalletPasses')
            ->label('Push content to wallet passes')
            ->icon(Heroicon::OutlinedWallet)
            ->requiresConfirmation()
            ->modalDescription('This will push the current card content to every Apple Wallet pass already issued for it, and update the Google Wallet class. Are you sure?')
            ->modalSubmitActionLabel('Push to passes')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                /** @var Collection<int, ShopDigitalCard> $records */
                $records->each(fn (ShopDigitalCard $card) => self::queue($card));

                self::notify();
            });
    }

    protected static function queue(ShopDigitalCard $card): void
    {
        dispatch(fn () => app(SyncAppleWalletPassesForDigitalCardAction::class)->handle($card));
        dispatch(fn () => app(SyncGoogleWalletClassAction::class)->handle($card));
    }

    protected static function notify(): void
    {
        Notification::make()
            ->title('Wallet passes are queued to be updated')
            ->success()
            ->send();
    }
}
