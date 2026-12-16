<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\RelationManagers;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrderDigitalItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class RecentOrdersRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'orderDigitalItems';

    #[Override]
    protected static ?string $title = 'Recent Orders';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrderDigitalItem> $query */
                return $query
                    ->whereRelation('order', fn (Builder $query) => $query->whereIn('state_id', [
                        OrderState::PAID,
                        OrderState::READY,
                        OrderState::SHIPPED,
                    ]))
                    ->with(['order.customer']);
            })
            ->defaultSort('created_at', 'desc')
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('order.order_key')
                    ->label('Order')
                    ->url(fn (ShopOrderDigitalItem $record): string => $record->order->is_digital_only
                        ? DigitalOrderResource::getUrl('view', ['record' => $record->order])
                        : OrderResource::getUrl('view', ['record' => $record->order])),

                TextColumn::make('order.customer.name')->label('Customer'),

                TextColumn::make('order.is_digital_only')
                    ->label('Bought')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Digital only' : 'With physical order'),

                TextColumn::make('digital_card_price')->label('Price')->money('GBP', divideBy: 100),

                TextColumn::make('created_at')->label('Date')->dateTime(),
            ]);
    }
}
