<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Tables;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopProductVariant;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductVariantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopProductVariant> $query */
                return $query
                    ->withoutGlobalScopes()
                    ->addSelect(['total_sold' => ProductResource::soldQuery('product_variant_id', 'shop_product_variants.id')]);
            })
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('title')->placeholder('-'),

                TextColumn::make('quantity')->numeric(),

                TextColumn::make('total_sold')->numeric()->placeholder('0'),

                TextColumn::make('weight')->numeric(),

                IconColumn::make('live')->boolean(),
            ]);
    }
}
