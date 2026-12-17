<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets\RelationManagers;

use App\Models\Shop\ShopOrderDigitalItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class DigitalItemsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'digitalItems';

    #[Override]
    protected static ?string $title = 'Digital Items';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrderDigitalItem> $query */
                return $query->with(['card' => fn ($query) => $query->withoutGlobalScopes()]);
            })
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('card.title')->label('Card'),

                TextColumn::make('digital_card_price')->label('Subtotal')->money('GBP', divideBy: 100),
            ]);
    }
}
