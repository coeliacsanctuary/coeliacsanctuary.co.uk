<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Tables;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\Orders\Actions\RefundOrderAction;
use App\Filament\Resources\Shop\Orders\Actions\ResendOrderAction;
use App\Filament\Resources\Shop\Orders\Actions\ShipOrderAction;
use App\Filament\Resources\Shop\Orders\Actions\ViewDispatchSlipAction;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Tables\Columns\CountryColumn;
use App\Filament\Tables\Columns\DispatchSlipColumn;
use App\Filament\Tables\Columns\ShippedColumn;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use Filament\Actions\ActionGroup;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrder> $query */
                return $query
                    ->where('is_digital_only', false)
                    ->whereNotIn('state_id', [
                        OrderState::BASKET,
                        OrderState::PENDING,
                        OrderState::EXPIRED,
                    ]);
            })
            ->recordUrl(fn (ShopOrder $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('order_key')
                    ->label('Order ID')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        /** @var Builder<ShopOrder> $query */
                        return $query->where(fn (Builder $query) => $query
                            ->where('id', $search)
                            ->orWhere('order_key', 'like', "%{$search}%")
                            ->orWhereRelation('customer', 'name', 'like', "%{$search}%")
                            ->orWhereHas('address', fn (Builder $query) => $query
                                ->where('line_1', 'like', "%{$search}%")
                                ->orWhere('town', 'like', "%{$search}%")
                                ->orWhere('postcode', 'like', "%{$search}%")));
                    }),

                TextColumn::make('payment.created_at')->label('Order Date')->dateTime(),

                TextColumn::make('address')
                    ->label('Address')
                    ->getStateUsing(fn (ShopOrder $record): string => nl2br(e($record->address->formatted_address ?? '')))
                    ->html(),

                TextColumn::make('items_quantity')
                    ->label('Items')
                    ->getStateUsing(fn (ShopOrder $record): int => (int) $record->items->sum(fn (ShopOrderItem $item): int => $item->quantity)),

                TextColumn::make('payment.total')->label('Total')->money('GBP', divideBy: 100),

                IconColumn::make('has_digital_items')->label('Has Digital Cards')->boolean(),

                TextColumn::make('payment.payment_type_id')->label('Payment Method'),

                TextColumn::make('payment.fee')->label('Processing Fee')->money('GBP', divideBy: 100),

                CountryColumn::make(),

                ShippedColumn::make('shipped'),

                DispatchSlipColumn::make('dispatch_slip'),
            ])
            ->recordActions([
                ActionGroup::make([
                    RefundOrderAction::make(),
                    ViewDispatchSlipAction::make(),
                    ShipOrderAction::make(),
                    ResendOrderAction::make(),
                ])
                    ->label('Actions')
                    ->button(),
            ]);
    }
}
