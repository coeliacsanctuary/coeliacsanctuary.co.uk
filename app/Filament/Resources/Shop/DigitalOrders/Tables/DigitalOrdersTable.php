<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalOrders\Tables;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Models\Shop\ShopOrder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DigitalOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrder> $query */
                return $query
                    ->where('is_digital_only', true)
                    ->whereNotIn('state_id', [
                        OrderState::BASKET,
                        OrderState::PENDING,
                        OrderState::EXPIRED,
                    ]);
            })
            ->recordUrl(fn (ShopOrder $record): string => DigitalOrderResource::getUrl('view', ['record' => $record]))
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('order_key')
                    ->label('Order ID')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        /** @var Builder<ShopOrder> $query */
                        return $query->where(fn (Builder $query) => $query
                            ->where('id', $search)
                            ->orWhereLike('order_key', "%{$search}%")
                            ->orWhereRelation('customer', 'name', 'like', "%{$search}%"));
                    }),

                TextColumn::make('payment.created_at')->label('Order Date')->dateTime(),

                TextColumn::make('digital_items_count')->label('Items'),

                TextColumn::make('payment.total')->label('Total')->money('GBP', divideBy: 100),

                TextColumn::make('payment.payment_type_id')->label('Payment Method'),

                TextColumn::make('payment.fee')->label('Processing Fee')->money('GBP', divideBy: 100),
            ]);
    }
}
