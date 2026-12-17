<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrderItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class RecentOrdersRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'orderItems';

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
                /** @var Builder<ShopOrderItem> $query */
                return $query
                    ->whereRelation('order', fn (Builder $query) => $query->whereIn('state_id', [
                        OrderState::PAID,
                        OrderState::READY,
                        OrderState::SHIPPED,
                    ]))
                    ->with([
                        'order.customer',
                        'variant' => fn ($query) => $query->withoutGlobalScopes(),
                    ]);
            })
            ->defaultSort('created_at', 'desc')
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('order.order_key')
                    ->label('Order')
                    ->url(fn (ShopOrderItem $record): string => OrderResource::getUrl('view', ['record' => $record->order])),

                TextColumn::make('order.customer.name')->label('Customer'),

                TextColumn::make('variant.title')->label('Variant')->placeholder('-'),

                TextColumn::make('quantity')->numeric(),

                TextColumn::make('created_at')->label('Date')->dateTime(),
            ]);
    }
}
