<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DiscountCodes\RelationManagers;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrder;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ClaimsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'orders';

    #[Override]
    protected static ?string $title = 'Claims';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrder> $query */
                return $query
                    ->withoutGlobalScopes()
                    ->whereNotIn('shop_orders.state_id', [
                        OrderState::BASKET,
                        OrderState::PENDING,
                        OrderState::EXPIRED,
                    ])
                    ->with(['payment']);
            })
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('shop_orders.id'))
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->recordUrl(fn (ShopOrder $record): string => $record->is_digital_only
                ? DigitalOrderResource::getUrl('view', ['record' => $record])
                : OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('order_key')->label('Order ID'),

                TextColumn::make('payment.created_at')->label('Order Date')->dateTime(),

                TextColumn::make('payment.discount')->label('Discount')->money('GBP', divideBy: 100),

                TextColumn::make('payment.total')->label('Total')->money('GBP', divideBy: 100),
            ]);
    }
}
