<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Actions;

use App\Actions\Shop\RefundOrderAction as ShopRefundOrderAction;
use App\DataObjects\Shop\RefundOrderDto;
use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPayment;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component as SchemaComponent;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class RefundOrderAction
{
    public static function make(): Action
    {
        return Action::make('refundOrder')
            ->label('Refund Order')
            ->icon(Heroicon::OutlinedReceiptRefund)
            ->color('danger')
            ->modalHeading('Refund Order')
            ->modalDescription('Are you sure you want to refund this order?')
            ->modalSubmitActionLabel('Refund Order')
            ->fillForm(fn (ShopOrder $record, array $arguments): array => [
                'refund_type' => 'full',
                'amount' => self::totals($record)['total'],
                'cancel' => ! self::isShipped($record) && (bool) ($arguments['cancel'] ?? false),
                'notify' => false,
            ])
            ->schema(fn (ShopOrder $record): array => self::fields($record))
            ->action(function (ShopOrder $record, array $data, Component $livewire, ShopRefundOrderAction $refundOrderAction): void {
                /** @var ShopPayment $payment */
                $payment = $record->payment;

                $refundOrderAction->handle($record, new RefundOrderDto(
                    isset($data['amount']) ? (int) round((float) $data['amount'] * 100) : $payment->total,
                    (string) ($data['note'] ?? ''),
                    self::isShipped($record) ? false : (bool) ($data['cancel'] ?? false),
                    (bool) ($data['notify'] ?? false),
                    filled($data['reason'] ?? null) ? (string) $data['reason'] : null,
                    filled($data['created_at'] ?? null) ? Carbon::parse($data['created_at']) : now(),
                ));

                $livewire->dispatch('orders-updated');

                Notification::make()
                    ->title('Order refunded')
                    ->success()
                    ->send();
            });
    }

    /** @return array<int, SchemaComponent> */
    protected static function fields(ShopOrder $order): array
    {
        $totals = self::totals($order);

        $hasDigital = (float) $totals['digital'] > 0;

        $baseFields = [
            Select::make('refund_type')
                ->label('Amount')
                ->options(array_filter([
                    'full' => 'Full Amount',
                    'no_postage' => 'Subtotal excluding postage',
                    'physical' => $hasDigital ? 'Physical Items Only' : null,
                    'physical_plus_postage' => $hasDigital ? 'Physical Plus Postage' : null,
                    'custom' => 'Custom',
                ]))
                ->default('full')
                ->selectablePlaceholder(false)
                ->live()
                ->afterStateUpdated(fn (?string $state, Set $set): mixed => $set('amount', match ($state) {
                    'no_postage' => $totals['subtotal'],
                    'physical' => $totals['physical'],
                    'physical_plus_postage' => number_format((float) $totals['physical'] + (float) $totals['postage'], 2, '.', ''),
                    'custom' => 0,
                    default => $totals['total'],
                })),
        ];

        if ($hasDigital) {
            $baseFields[] = Text::make('Please note, this order contains digital items, access to digital items can not be revoked if you refund the full amount.');
        }

        $baseFields = [
            ...$baseFields,
            TextInput::make('amount')
                ->hiddenLabel()
                ->prefix('£')
                ->numeric()
                ->maxValue((float) $totals['total'])
                ->disabled(fn (Get $get): bool => $get('refund_type') !== 'custom')
                ->dehydrated()
                ->helperText("Subtotal: £{$totals['subtotal']} / Physical Total: £{$totals['physical']} / Digital Total: £{$totals['digital']} / Postage: £{$totals['postage']} / Fee: £{$totals['fee']}"),

            Textarea::make('note')
                ->label('Internal Note')
                ->rows(2),
        ];

        if ( ! $order->payment?->response?->charge_id) {
            return [
                Text::make('This order can not be automatically refunded in Stripe, you can only create a manual log of the refund.')->color('danger'),
                ...$baseFields,
                DateTimePicker::make('created_at')->label('Refund Date'),
            ];
        }

        return [
            ...$baseFields,
            Checkbox::make('cancel')
                ->label('Cancel Order')
                ->disabled(self::isShipped($order))
                ->live()
                ->afterStateUpdated(function (bool $state, Set $set): void {
                    if ($state) {
                        $set('notify', false);
                    }
                }),

            Checkbox::make('notify')
                ->label('Notify Customer')
                ->live()
                ->disabled(fn (Get $get): bool => (bool) $get('cancel'))
                ->helperText(fn (Get $get): ?string => $get('cancel') ? 'Customer will be automatically notified when canceling an order' : null)
                ->afterStateUpdated(function (bool $state, Set $set): void {
                    if ( ! $state) {
                        $set('reason', null);
                    }
                }),

            Textarea::make('reason')
                ->label('Reason for refund')
                ->helperText('Included on the email to the customer, optional')
                ->hidden(fn (Get $get): bool => (bool) $get('cancel'))
                ->disabled(fn (Get $get): bool => ! $get('notify')),
        ];
    }

    protected static function isShipped(ShopOrder $order): bool
    {
        return $order->state_id->value >= OrderState::SHIPPED->value;
    }

    /** @return array{total: string, subtotal: string, physical: string, digital: string, postage: string, fee: string} */
    protected static function totals(ShopOrder $order): array
    {
        /** @var ShopPayment $payment */
        $payment = $order->payment;

        $format = fn (int|float $pence): string => number_format($pence / 100, 2, '.', '');

        return [
            'total' => $format($payment->total),
            'subtotal' => $format($payment->subtotal),
            'physical' => $format($order->items->sum(fn (ShopOrderItem $item): int => $item->quantity * $item->product_price)),
            'digital' => $format($order->digitalItems->sum(fn (ShopOrderDigitalItem $item): int => $item->digital_card_price)),
            'postage' => $format($payment->postage),
            'fee' => $format((int) $payment->fee),
        ];
    }
}
