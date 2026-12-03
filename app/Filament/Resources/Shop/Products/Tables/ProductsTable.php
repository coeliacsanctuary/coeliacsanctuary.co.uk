<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Tables;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (ShopProduct $record): string => ProductResource::getUrl('view', ['record' => $record]))
            ->recordClasses(fn (ShopProduct $record): ?string => $record->variants->contains(fn (ShopProductVariant $variant): bool => $variant->live && $variant->quantity < 5)
                ? 'bg-danger-50 dark:bg-danger-950'
                : null)
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('pinned')->orderBy('title'))
            ->columns([
                TextColumn::make('title')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('categories_list')
                    ->label('Categories')
                    ->getStateUsing(fn (ShopProduct $record): string => $record->categories->map(fn (ShopCategory $category): string => $category->title)->join(', ')),

                TextColumn::make('current_price')
                    ->label('Price')
                    ->money('GBP', divideBy: 100),

                TextColumn::make('variant_titles')
                    ->label('Variants')
                    ->getStateUsing(fn (ShopProduct $record): array => $record->variants->map(fn (ShopProductVariant $variant): string => $variant->title ?: '-')->all())
                    ->listWithLineBreaks(),

                ViewColumn::make('variant_quantities')
                    ->label('Quantity')
                    ->view('filament.tables.columns.product-variant-quantities'),

                TextColumn::make('variant_live')
                    ->label('')
                    ->getStateUsing(fn (ShopProduct $record): array => $record->variants->map(fn (ShopProductVariant $variant): string => $variant->live ? 'Live' : 'Not Live')->all())
                    ->listWithLineBreaks()
                    ->weight(FontWeight::SemiBold)
                    ->color(fn (string $state): string => $state === 'Live' ? 'success' : 'danger'),

                TextColumn::make('total_sold')
                    ->numeric()
                    ->placeholder('0')
                    ->sortable(),

                TextColumn::make('sold_last_month')
                    ->label('Sold in last month')
                    ->numeric()
                    ->placeholder('0')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('live')
                    ->default(true)
                    ->trueLabel('Live')
                    ->falseLabel('Not Live')
                    ->queries(
                        true: fn (Builder $query): Builder => static::whereHasVariantLive($query, true),
                        false: fn (Builder $query): Builder => static::whereHasVariantLive($query, false),
                        blank: fn (Builder $query): Builder => $query,
                    ),

                SelectFilter::make('quantity')
                    ->options([
                        5 => '< 5',
                        10 => '< 10',
                        20 => '< 20',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $query, string|int $value): Builder => $query->whereRelation('variants', 'quantity', '<', (int) $value),
                    )),
            ]);
    }

    /**
     * @param  Builder<ShopProduct>  $query
     * @return Builder<ShopProduct>
     */
    protected static function whereHasVariantLive(Builder $query, bool $live): Builder
    {
        return $query->whereHas('variants', function (Builder $query) use ($live): Builder {
            /** @var Builder<ShopProductVariant> $query */
            return $query->withoutGlobalScopes()->where('live', $live);
        });
    }
}
