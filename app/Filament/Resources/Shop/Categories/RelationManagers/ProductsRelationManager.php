<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Categories\RelationManagers;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopProduct;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ProductsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'products';

    #[Override]
    protected static ?string $relatedResource = ProductResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopProduct> $query */
                return ProductResource::withListData($query->withoutGlobalScopes());
            })
            ->headerActions([
                CreateAction::make()
                    ->url(fn (): string => ProductResource::getUrl('create', ['category' => $this->getOwnerRecord()->getKey()])),
            ]);
    }
}
