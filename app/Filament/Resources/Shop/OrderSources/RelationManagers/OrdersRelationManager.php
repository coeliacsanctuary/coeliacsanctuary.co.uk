<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderSources\RelationManagers;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopSource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

class OrdersRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'orders';

    #[Override]
    protected static ?string $relatedResource = OrderResource::class;

    /** @param ShopSource $ownerRecord */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->source !== 'Other';
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrder> $query */
                return $query
                    ->with(['postageCountry', 'payment', 'payment.response', 'address', 'items', 'digitalItems'])
                    ->withCount('items');
            });
    }
}
