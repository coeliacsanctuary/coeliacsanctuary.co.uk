<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Models\Shop\ShopSource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class SourcesRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'sources';

    #[Override]
    protected static ?string $title = 'Where did you find us?';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopSource> $query */
                return $query->withCount('orders');
            })
            ->defaultSort('id')
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('id')->label('ID')->searchable(),

                TextColumn::make('source')->label('Source')->searchable(),

                TextColumn::make('orders_count')->label('Orders')->sortable(),
            ]);
    }
}
