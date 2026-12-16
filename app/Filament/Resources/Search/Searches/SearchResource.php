<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Search\Searches\Pages\ListSearches;
use App\Filament\Resources\Search\Searches\Pages\ViewSearch;
use App\Filament\Resources\Search\Searches\RelationManagers\SearchHistoryRelationManager;
use App\Filament\Resources\Search\Searches\Schemas\SearchInfolist;
use App\Filament\Resources\Search\Searches\Tables\SearchesTable;
use App\Models\Search\Search;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class SearchResource extends BaseResource
{
    #[Override]
    protected static ?string $model = Search::class;

    #[Override]
    protected static ?string $modelLabel = 'Search Term';

    #[Override]
    protected static ?string $recordTitleAttribute = 'term';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return SearchInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SearchesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SearchHistoryRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSearches::route('/'),
            'view' => ViewSearch::route('/{record}'),
        ];
    }
}
