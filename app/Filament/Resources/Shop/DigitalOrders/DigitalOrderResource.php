<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalOrders;

use App\Filament\RelationManagers\Shop\DigitalItemsRelationManager;
use App\Filament\RelationManagers\Shop\RefundsRelationManager;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\DigitalOrders\Pages\ListDigitalOrders;
use App\Filament\Resources\Shop\DigitalOrders\Pages\ViewDigitalOrder;
use App\Filament\Resources\Shop\DigitalOrders\Schemas\DigitalOrderInfolist;
use App\Filament\Resources\Shop\DigitalOrders\Tables\DigitalOrdersTable;
use App\Models\Shop\ShopOrder;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class DigitalOrderResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopOrder::class;

    #[Override]
    protected static ?string $modelLabel = 'Digital Order';

    #[Override]
    protected static ?string $recordTitleAttribute = 'order_key';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    public static function canCreate(): bool
    {
        return false;
    }

    /** @return Builder<ShopOrder> */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ShopOrder> $query */
        $query = parent::getEloquentQuery();

        return $query
            ->with(['payment', 'payment.response', 'digitalItems'])
            ->withCount('digitalItems');
    }

    public static function infolist(Schema $schema): Schema
    {
        return DigitalOrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DigitalOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DigitalItemsRelationManager::class,
            RefundsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDigitalOrders::route('/'),
            'view' => ViewDigitalOrder::route('/{record}'),
        ];
    }
}
