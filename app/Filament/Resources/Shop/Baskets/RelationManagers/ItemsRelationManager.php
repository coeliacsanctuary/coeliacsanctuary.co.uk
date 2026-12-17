<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets\RelationManagers;

use App\Models\Shop\ShopOrderItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ItemsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'items';

    #[Override]
    protected static ?string $title = 'Items';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrderItem> $query */
                $withoutScopes = fn ($query) => $query->withoutGlobalScopes();

                return $query->with([
                    'product' => $withoutScopes,
                    'variant' => $withoutScopes,
                    'product.media',
                ]);
            })
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                ImageColumn::make('image')
                    ->getStateUsing(fn (ShopOrderItem $record): string => $record->product->main_image)
                    ->imageSize(92),

                TextColumn::make('product.title')->label('Product'),

                TextColumn::make('variant.title')->label('Variant'),

                TextColumn::make('quantity')->numeric(),

                TextColumn::make('product_price')->label('Line Price')->money('GBP', divideBy: 100),

                TextColumn::make('subtotal')
                    ->getStateUsing(fn (ShopOrderItem $record): int => $record->product_price * $record->quantity)
                    ->money('GBP', divideBy: 100),
            ]);
    }
}
