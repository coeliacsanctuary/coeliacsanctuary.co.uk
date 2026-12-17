<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\PostagePrices;

use App\Enums\Shop\PostageArea;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\PostagePrices\Pages\EditPostagePrice;
use App\Filament\Resources\Shop\PostagePrices\Pages\ListPostagePrices;
use App\Filament\Resources\Shop\PostagePrices\Pages\ViewPostagePrice;
use App\Filament\Resources\Shop\PostagePrices\Schemas\PostagePriceForm;
use App\Filament\Resources\Shop\PostagePrices\Schemas\PostagePriceInfolist;
use App\Filament\Resources\Shop\PostagePrices\Tables\PostagePricesTable;
use App\Models\Shop\ShopPostagePrice;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class PostagePriceResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopPostagePrice::class;

    #[Override]
    protected static ?string $modelLabel = 'Postage Price';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return PostagePriceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PostagePriceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PostagePricesTable::configure($table);
    }

    /** @return Builder<ShopPostagePrice> */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ShopPostagePrice> $query */
        $query = parent::getEloquentQuery();

        return $query
            ->where('postage_country_area_id', PostageArea::UK)
            ->with('shippingMethod');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPostagePrices::route('/'),
            'view' => ViewPostagePrice::route('/{record}'),
            'edit' => EditPostagePrice::route('/{record}/edit'),
        ];
    }
}
