<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryCounties;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\EatingOut\EateryCounties\Pages\CreateEateryCounty;
use App\Filament\Resources\EatingOut\EateryCounties\Pages\EditEateryCounty;
use App\Filament\Resources\EatingOut\EateryCounties\Pages\ListEateryCounties;
use App\Filament\Resources\EatingOut\EateryCounties\Pages\ViewEateryCounty;
use App\Filament\Resources\EatingOut\EateryCounties\RelationManagers\BoroughsRelationManager;
use App\Filament\Resources\EatingOut\EateryCounties\RelationManagers\TownsRelationManager;
use App\Filament\Resources\EatingOut\EateryCounties\Schemas\EateryCountyForm;
use App\Filament\Resources\EatingOut\EateryCounties\Schemas\EateryCountyInfolist;
use App\Filament\Resources\EatingOut\EateryCounties\Tables\EateryCountiesTable;
use App\Models\EatingOut\EateryCounty;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class EateryCountyResource extends BaseResource
{
    #[Override]
    protected static ?string $model = EateryCounty::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    #[Override]
    protected static ?string $recordTitleAttribute = 'county';

    #[Override]
    protected static ?string $navigationLabel = 'Counties';

    public static function form(Schema $schema): Schema
    {
        return EateryCountyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EateryCountyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EateryCountiesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEateryCounties::route('/'),
            'create' => CreateEateryCounty::route('/create'),
            'view' => ViewEateryCounty::route('/{record}'),
            'edit' => EditEateryCounty::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            TownsRelationManager::class,
            BoroughsRelationManager::class,
        ];
    }
}
