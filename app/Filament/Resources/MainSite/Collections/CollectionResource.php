<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Collections;

use App\Filament\Resources\MainSite\Collections\Pages\ListCollections;
use App\Filament\Resources\MainSite\Collections\Pages\CreateCollection;
use App\Filament\Resources\MainSite\Collections\Pages\EditCollection;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\MainSite\Collections\Schemas\CollectionForm;
use App\Filament\Resources\MainSite\Collections\Tables\CollectionsTable;
use App\Filament\Transformers\StatusTransformer;
use App\Models\Collections\Collection;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class CollectionResource extends BaseResource
{
    #[Override]
    protected static ?string $model = Collection::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    #[Override]
    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->reorder('id', 'desc');
    }

    public static function form(Schema $schema): Schema
    {
        return CollectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CollectionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCollections::route('/'),
            'create' => CreateCollection::route('/create'),
            'edit' => EditCollection::route('/{record}/edit'),
        ];
    }

    public static function mutateForSave(array $data): array
    {
        return StatusTransformer::transform($data);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'slug'];
    }
}
