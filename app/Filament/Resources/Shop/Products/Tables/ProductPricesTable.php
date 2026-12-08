<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Tables;

use App\Models\Shop\ShopPrice;
use Closure;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductPricesTable
{
    /** @param Closure(): array<int, string> $statuses */
    public static function configure(Table $table, Closure $statuses): Table
    {
        $status = fn (ShopPrice $record): string => $statuses()[$record->id] ?? 'previous';

        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('start_at')->orderByDesc('id'))
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->recordClasses(fn (ShopPrice $record): ?string => match ($status($record)) {
                'current', 'sale' => 'bg-success-50 dark:bg-success-950',
                'was' => 'bg-warning-50 dark:bg-warning-950',
                default => null,
            })
            ->columns([
                TextColumn::make('price')->money('GBP', divideBy: 100),

                TextColumn::make('status')
                    ->badge()
                    ->getStateUsing($status)
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'current', 'sale' => 'success',
                        'was' => 'warning',
                        'upcoming' => 'info',
                        default => 'gray',
                    }),

                IconColumn::make('sale_price')->label('Is a Sale Price')->boolean(),

                TextColumn::make('start_at')->date(),

                TextColumn::make('end_at')->date()->placeholder('-'),
            ])
            ->filters([
                Filter::make('hide_previous')
                    ->label('Hide previous prices')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->whereIn('id', array_keys($statuses()))),
            ]);
    }
}
