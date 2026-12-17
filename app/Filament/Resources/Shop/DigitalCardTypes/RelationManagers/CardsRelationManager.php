<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\RelationManagers;

use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Models\Shop\ShopDigitalCard;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class CardsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'cards';

    #[Override]
    protected static ?string $relatedResource = DigitalCardResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopDigitalCard> $query */
                $withoutScopes = fn ($query) => $query->withoutGlobalScopes();

                return $query->withoutGlobalScopes()->with([
                    'price',
                    'type' => $withoutScopes,
                    'product' => $withoutScopes,
                ]);
            });
    }
}
