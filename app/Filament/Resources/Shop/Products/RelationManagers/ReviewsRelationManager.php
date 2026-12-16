<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrderReviewItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ReviewsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'reviews';

    #[Override]
    protected static ?string $title = 'Reviews';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrderReviewItem> $query */
                return $query->with(['parent', 'order']);
            })
            ->defaultSort('created_at', 'desc')
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('parent.name')
                            ->size(TextSize::Large)
                            ->weight(FontWeight::Bold),

                        TextColumn::make('order.order_key')
                            ->icon(Heroicon::OutlinedShoppingBag)
                            ->color('gray')
                            ->url(fn (ShopOrderReviewItem $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null)
                            ->openUrlInNewTab()
                            ->grow(false),
                    ]),

                    ViewColumn::make('product_review')
                        ->view('filament.tables.columns.product-review'),

                    TextColumn::make('created_at')
                        ->prefix('Submitted ')
                        ->dateTime()
                        ->color('gray')
                        ->size(TextSize::Small),
                ])->space(3),
            ])
            ->contentGrid(['md' => 1]);
    }
}
