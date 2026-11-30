<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Models\Shop\ShopOrderReview;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static ?string $title = 'Review';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrderReview> $query */
                return $query->with(['products.product' => fn ($query) => $query->withoutGlobalScopes()]);
            })
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        /** @var Builder<ShopOrderReview> $query */
                        return $query->where('id', $search);
                    }),

                ViewColumn::make('reviewed_products')
                    ->label('Reviewed Products')
                    ->view('filament.tables.columns.order-review-products'),

                TextColumn::make('created_at')->label('Created At')->date(),
            ]);
    }
}
