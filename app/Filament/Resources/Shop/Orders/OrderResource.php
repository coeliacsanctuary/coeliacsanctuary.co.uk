<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders;

use App\Enums\Shop\OrderState;
use App\Filament\RelationManagers\Shop\DigitalItemsRelationManager;
use App\Filament\RelationManagers\Shop\RefundsRelationManager;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Filament\Resources\Shop\Orders\Pages\OrderDispatchSlip;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Filament\Resources\Shop\Orders\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\SourcesRelationManager;
use App\Filament\Resources\Shop\Orders\Schemas\OrderInfolist;
use App\Filament\Resources\Shop\Orders\Tables\OrdersTable;
use App\Models\Shop\ShopOrder;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class OrderResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopOrder::class;

    #[Override]
    protected static ?string $modelLabel = 'Order';

    #[Override]
    protected static ?string $recordTitleAttribute = 'order_key';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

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
            ->with(['postageCountry', 'payment', 'payment.response', 'address', 'items', 'digitalItems'])
            ->withCount('items');
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            DigitalItemsRelationManager::class,
            ReviewsRelationManager::class,
            SourcesRelationManager::class,
            RefundsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'dispatch-slip' => OrderDispatchSlip::route('/dispatch-slip/{ids?}'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ShopOrder::query()->whereIn('state_id', [OrderState::PAID, OrderState::READY])->count();

        if ($count > 0) {
            return (string) $count;
        }

        return null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }
}
