<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderSources;

use App\Builders\Shop\ShopSourceBuilder;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\OrderSources\Pages\ListOrderSources;
use App\Filament\Resources\Shop\OrderSources\Pages\ViewOrderSource;
use App\Filament\Resources\Shop\OrderSources\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Shop\OrderSources\Schemas\OrderSourceInfolist;
use App\Filament\Resources\Shop\OrderSources\Tables\OrderSourcesTable;
use App\Models\Shop\ShopSource;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class OrderSourceResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopSource::class;

    #[Override]
    protected static ?string $modelLabel = 'Order Source';

    #[Override]
    protected static ?string $recordTitleAttribute = 'source';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    public static function canCreate(): bool
    {
        return false;
    }

    /** @return Builder<ShopSource> */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        /** @var ShopSourceBuilder $query */
        $query = parent::getRecordRouteBindingEloquentQuery();

        return $query->withOrdersCount();
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderSourceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrderSourcesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrderSources::route('/'),
            'view' => ViewOrderSource::route('/{record}'),
        ];
    }
}
