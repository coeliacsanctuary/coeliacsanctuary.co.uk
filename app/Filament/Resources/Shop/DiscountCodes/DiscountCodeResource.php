<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DiscountCodes;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\DiscountCodes\Pages\CreateDiscountCode;
use App\Filament\Resources\Shop\DiscountCodes\Pages\EditDiscountCode;
use App\Filament\Resources\Shop\DiscountCodes\Pages\ListDiscountCodes;
use App\Filament\Resources\Shop\DiscountCodes\Pages\ViewDiscountCode;
use App\Filament\Resources\Shop\DiscountCodes\RelationManagers\ClaimsRelationManager;
use App\Filament\Resources\Shop\DiscountCodes\Schemas\DiscountCodeForm;
use App\Filament\Resources\Shop\DiscountCodes\Schemas\DiscountCodeInfolist;
use App\Filament\Resources\Shop\DiscountCodes\Tables\DiscountCodesTable;
use App\Models\Shop\ShopDiscountCode;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class DiscountCodeResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopDiscountCode::class;

    #[Override]
    protected static ?string $modelLabel = 'Discount Code';

    #[Override]
    protected static ?string $recordTitleAttribute = 'name';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    public static function form(Schema $schema): Schema
    {
        return DiscountCodeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DiscountCodeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DiscountCodesTable::configure($table);
    }

    /** @return Builder<ShopDiscountCode> */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ShopDiscountCode> $query */
        $query = parent::getEloquentQuery();

        return $query->withCount('used');
    }

    public static function getRelations(): array
    {
        return [
            ClaimsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiscountCodes::route('/'),
            'create' => CreateDiscountCode::route('/create'),
            'view' => ViewDiscountCode::route('/{record}'),
            'edit' => EditDiscountCode::route('/{record}/edit'),
        ];
    }
}
