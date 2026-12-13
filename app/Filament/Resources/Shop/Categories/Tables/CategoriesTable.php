<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Categories\Tables;

use App\Filament\Resources\Shop\Categories\CategoryResource;
use App\Models\Shop\ShopCategory;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (ShopCategory $record): string => CategoryResource::getUrl('view', ['record' => $record]))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw('case live_products when 0 then 0 else 1 end desc')
                ->orderBy('title'))
            ->columns([
                TextColumn::make('title')
                    ->searchable(),

                SpatieMediaLibraryImageColumn::make('image')->collection('primary'),

                IconColumn::make('is_live')
                    ->label('Is Live')
                    ->getStateUsing(fn (ShopCategory $record): bool => $record->live_products > 0)
                    ->boolean(),

                TextColumn::make('products_count')
                    ->label('Products')
                    ->numeric(),

                TextColumn::make('live_products')
                    ->label('Live Products')
                    ->numeric(),
            ]);
    }
}
