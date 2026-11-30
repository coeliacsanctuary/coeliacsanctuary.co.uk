<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Pages;

use App\Actions\Shop\ResetOrderPrintStatusAction;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Orders\Widgets\OrderIncomeStat;
use App\Filament\Resources\Shop\Orders\Widgets\OrderSalesStat;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Resources\Pages\ListRecords;
use Livewire\Component;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('resetPrintStatus')
                    ->label('Reset Print Status')
                    ->requiresConfirmation()
                    ->modalDescription('Are you sure you want to reset the print status?')
                    ->action(function (ResetOrderPrintStatusAction $resetOrderPrintStatusAction, Component $livewire): void {
                        $resetOrderPrintStatusAction->handle();

                        $livewire->dispatch('orders-updated');

                        Notification::make()
                            ->title('Print status reset')
                            ->success()
                            ->send();
                    }),
            ])
                ->label('Actions')
                ->color('gray')
                ->button(),

            Action::make('printAllOrders')
                ->label('Print All Orders')
                ->icon(Heroicon::OutlinedPrinter)
                ->url(OrderResource::getUrl('dispatch-slip', ['ids' => 'all']))
                ->openUrlInNewTab(),
        ];
    }

    /** @return array<int, class-string> */
    protected function getHeaderWidgets(): array
    {
        return [
            OrderSalesStat::class,
            OrderIncomeStat::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 2;
    }
}
