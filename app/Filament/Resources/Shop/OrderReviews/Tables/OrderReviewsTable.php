<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderReviews\Tables;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrderReview;
use App\Models\Shop\ShopOrderReviewItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class OrderReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrderReview> $query */
                return $query->with([
                    'order',
                    'products.product' => fn ($query) => $query->withoutGlobalScopes(),
                ]);
            })
            ->defaultSort('created_at', 'desc')
            ->searchable()
            ->searchUsing(function (Builder $query, string $search): Builder {
                /** @var Builder<ShopOrderReview> $query */
                return $query->where(fn (Builder $query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereHas('order', fn (Builder $query) => $query->whereLike('order_key', "%{$search}%")));
            })
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('name')
                            ->size(TextSize::Large)
                            ->weight(FontWeight::Bold),

                        TextColumn::make('order.order_key')
                            ->icon(Heroicon::OutlinedShoppingBag)
                            ->color('gray')
                            ->url(fn (ShopOrderReview $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null)
                            ->openUrlInNewTab()
                            ->hidden(fn (Component $livewire): bool => $livewire instanceof RelationManager)
                            ->grow(false),
                    ]),

                    ViewColumn::make('reviewed_products')
                        ->view('filament.tables.columns.order-review-products'),

                    TextColumn::make('created_at')
                        ->prefix('Submitted ')
                        ->dateTime()
                        ->color('gray')
                        ->size(TextSize::Small),
                ])->space(3),
            ])
            ->contentGrid(['md' => 1])
            ->filters([
                Filter::make('low_rating')
                    ->label('3 stars or fewer')
                    ->query(fn (Builder $query): Builder => $query->whereHas('products', function (Builder $query): Builder {
                        /** @var Builder<ShopOrderReviewItem> $query */
                        return $query->where('rating', '<=', 3);
                    })),

                Filter::make('has_written_review')
                    ->label('Has written review')
                    ->query(fn (Builder $query): Builder => $query->whereHas('products', function (Builder $query): Builder {
                        /** @var Builder<ShopOrderReviewItem> $query */
                        return $query->whereNotNull('review')->where('review', '!=', '');
                    })),
            ]);
    }
}
