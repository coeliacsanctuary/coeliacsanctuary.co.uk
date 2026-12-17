<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\Baskets\Pages\ListBaskets;
use App\Filament\Resources\Shop\Baskets\Pages\ViewBasket;
use App\Filament\Resources\Shop\Baskets\RelationManagers\DigitalItemsRelationManager;
use App\Filament\Resources\Shop\Baskets\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Shop\Baskets\Schemas\BasketInfolist;
use App\Filament\Resources\Shop\Baskets\Tables\BasketsTable;
use App\Models\Shop\ShopOrder;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class BasketResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopOrder::class;

    #[Override]
    protected static ?string $modelLabel = 'Basket';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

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
            ->select('*')
            ->selectSub('
                COALESCE((
                    SELECT SUM(product_price * quantity)
                    FROM shop_order_items i
                    WHERE i.order_id = shop_orders.id
                ), 0)
                +
                COALESCE((
                    SELECT SUM(digital_card_price)
                    FROM shop_order_digital_items di
                    WHERE di.order_id = shop_orders.id
                ), 0)
            ', 'subtotal')
            ->with(['postageCountry', 'customer'])
            ->withCount(['items', 'digitalItems'])
            ->whereIn('state_id', [
                OrderState::BASKET,
                OrderState::PENDING,
                OrderState::EXPIRED,
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BasketInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BasketsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            DigitalItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBaskets::route('/'),
            'view' => ViewBasket::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ShopOrder::query()->where('state_id', OrderState::BASKET)->count();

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
