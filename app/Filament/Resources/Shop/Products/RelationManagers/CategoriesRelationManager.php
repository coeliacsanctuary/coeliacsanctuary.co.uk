<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Models\Shop\ShopCategory;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class CategoriesRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'categories';

    #[Override]
    protected static ?string $title = 'Categories';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopCategory> $query */
                return $query->withoutGlobalScopes();
            })
            ->paginated(false)
            ->columns([
                TextColumn::make('title'),
            ]);
    }
}
