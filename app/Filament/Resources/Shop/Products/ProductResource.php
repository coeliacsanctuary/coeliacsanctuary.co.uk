<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products;

use App\Enums\Shop\OrderState;
use App\Filament\RelationManagers\SealiacOverviewsRelationManager;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\Products\Pages\CreateProduct;
use App\Filament\Resources\Shop\Products\Pages\EditProduct;
use App\Filament\Resources\Shop\Products\Pages\ListProducts;
use App\Filament\Resources\Shop\Products\Pages\ViewProduct;
use App\Filament\Resources\Shop\Products\RelationManagers\CategoriesRelationManager;
use App\Filament\Resources\Shop\Products\RelationManagers\PricesRelationManager;
use App\Filament\Resources\Shop\Products\RelationManagers\RecentOrdersRelationManager;
use App\Filament\Resources\Shop\Products\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Shop\Products\RelationManagers\SearchTermsRelationManager;
use App\Filament\Resources\Shop\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\Shop\Products\Schemas\ProductForm;
use App\Filament\Resources\Shop\Products\Schemas\ProductInfolist;
use App\Filament\Resources\Shop\Products\Tables\ProductsTable;
use App\Jobs\Shop\SyncProductToGoogleMerchantJob;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopPrice;
use App\Models\Shop\ShopProduct;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ProductResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopProduct::class;

    #[Override]
    protected static ?string $modelLabel = 'Product';

    #[Override]
    protected static ?string $recordTitleAttribute = 'title';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProductInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    /** @return Builder<ShopProduct> */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ShopProduct> $query */
        $query = parent::getEloquentQuery();

        return static::withListData($query);
    }

    /**
     * @param  Builder<ShopProduct>  $query
     * @return Builder<ShopProduct>
     */
    public static function withListData(Builder $query): Builder
    {
        $withoutScopes = fn ($query) => $query->withoutGlobalScopes();

        return $query
            ->with([
                'prices',
                'categories' => $withoutScopes,
                'variants' => $withoutScopes,
            ])
            ->addSelect(['total_sold' => static::soldQuery('product_id', 'shop_products.id')])
            ->addSelect(['sold_last_month' => static::soldQuery('product_id', 'shop_products.id', lastMonth: true)])
            ->withCount('variants');
    }

    /** @return Builder<ShopOrderItem> */
    public static function soldQuery(string $column, string $parentColumn, bool $lastMonth = false): Builder
    {
        return ShopOrderItem::query()
            ->selectRaw('sum(quantity)')
            ->whereColumn($column, $parentColumn)
            ->whereRelation('order', fn (Builder $relation) => $relation
                ->whereIn('state_id', [
                    OrderState::PAID,
                    OrderState::READY,
                    OrderState::SHIPPED,
                ])
                ->when($lastMonth, fn (Builder $relation) => $relation->where('created_at', '>', now()->subMonth())));
    }

    /** @return array<int, string> */
    public static function priceStatuses(ShopProduct $product): array
    {
        $product->load('prices');

        $statuses = [];

        $live = $product->currentPrices()->values();

        /** @var ShopPrice|null $current */
        $current = $live->first();

        if ($current) {
            $statuses[$current->id] = $current->sale_price ? 'sale' : 'current';
        }

        /** @var ShopPrice|null $was */
        $was = $current?->sale_price ? $live->get(1) : null;

        if ($was) {
            $statuses[$was->id] = 'was';
        }

        $product->prices
            ->filter(fn (ShopPrice $price): bool => $price->start_at->isFuture())
            ->each(function (ShopPrice $price) use (&$statuses): void {
                $statuses[$price->id] = 'upcoming';
            });

        return $statuses;
    }

    public static function syncToGoogleMerchant(ShopProduct $product): void
    {
        if ( ! config('google-merchant.enabled')) {
            return;
        }

        SyncProductToGoogleMerchantJob::dispatch($product);
    }

    public static function getRelations(): array
    {
        return [
            VariantsRelationManager::class,
            PricesRelationManager::class,
            RecentOrdersRelationManager::class,
            ReviewsRelationManager::class,
            CategoriesRelationManager::class,
            SealiacOverviewsRelationManager::class,
            SearchTermsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'view' => ViewProduct::route('/{record}'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
