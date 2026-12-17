<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Actions;

use App\Actions\Shop\ResendOrderAction as ShopResendOrderAction;
use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Component;

class ResendOrderAction
{
    public static function make(): Action
    {
        return Action::make('resendOrder')
            ->label('Resend Order')
            ->icon(Heroicon::OutlinedArrowPath)
            ->disabled(fn (ShopOrder $record): bool => $record->state_id !== OrderState::SHIPPED)
            ->modalSubmitActionLabel('Resend Order')
            ->fillForm(fn (ShopOrder $record): array => [
                'quantities' => $record->items->mapWithKeys(fn (ShopOrderItem $item): array => [$item->id => $item->quantity])->all(),
            ])
            ->schema(fn (ShopOrder $record): array => [
                ...$record->items
                    ->map(fn (ShopOrderItem $item): array => [
                        Text::make($item->product_title)->weight('bold'),

                        TextInput::make("quantities.{$item->id}")
                            ->label('Quantity')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue($item->quantity)
                            ->live(onBlur: true),
                    ])
                    ->flatten()
                    ->all(),

                Actions::make([
                    Action::make('generateDispatchSlip')
                        ->label('Generate Dispatch Slip')
                        ->size('lg')
                        ->url(fn (Get $get): string => OrderResource::getUrl('dispatch-slip', [
                            'ids' => $record->id,
                            'resend' => 'true',
                            'options' => json_encode(self::overrides($get('quantities'))->all()),
                        ]))
                        ->openUrlInNewTab(),
                ])->key('generateDispatchSlipActions'),
            ])
            ->action(function (ShopOrder $record, array $data, Component $livewire, ShopResendOrderAction $resendOrderAction): void {
                $resendOrderAction->handle($record, self::overrides($data['quantities'] ?? []));

                $livewire->dispatch('orders-updated');

                Notification::make()
                    ->title('Order resent')
                    ->success()
                    ->send();
            });
    }

    /**
     * @param  array<int|string, int|string|null>|null  $quantities
     * @return Collection<int, int>
     */
    protected static function overrides(?array $quantities): Collection
    {
        return collect($quantities ?? [])
            ->reject(fn (int|string|null $quantity): bool => $quantity === null || $quantity === '')
            ->mapWithKeys(fn (int|string $quantity, int|string $itemId): array => [(int) $itemId => (int) $quantity]);
    }
}
