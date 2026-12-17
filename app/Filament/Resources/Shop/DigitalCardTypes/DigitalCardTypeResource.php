<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\DigitalCardTypes\Pages\EditDigitalCardType;
use App\Filament\Resources\Shop\DigitalCardTypes\Pages\ListDigitalCardTypes;
use App\Filament\Resources\Shop\DigitalCardTypes\Pages\ViewDigitalCardType;
use App\Filament\Resources\Shop\DigitalCardTypes\RelationManagers\CardsRelationManager;
use App\Filament\Resources\Shop\DigitalCardTypes\Schemas\DigitalCardTypeForm;
use App\Filament\Resources\Shop\DigitalCardTypes\Schemas\DigitalCardTypeInfolist;
use App\Filament\Resources\Shop\DigitalCardTypes\Tables\DigitalCardTypesTable;
use App\Models\Shop\ShopDigitalCardType;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class DigitalCardTypeResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopDigitalCardType::class;

    #[Override]
    protected static ?string $modelLabel = 'Digital Card Type';

    #[Override]
    protected static ?string $recordTitleAttribute = 'title';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return DigitalCardTypeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DigitalCardTypeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DigitalCardTypesTable::configure($table);
    }

    /** @return Builder<ShopDigitalCardType> */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ShopDigitalCardType> $query */
        $query = parent::getEloquentQuery();

        return $query->with(['category' => fn ($query) => $query->withoutGlobalScopes()]);
    }

    public static function getRelations(): array
    {
        return [
            CardsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDigitalCardTypes::route('/'),
            'view' => ViewDigitalCardType::route('/{record}'),
            'edit' => EditDigitalCardType::route('/{record}/edit'),
        ];
    }
}
