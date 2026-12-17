<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Categories;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\Categories\Pages\CreateCategory;
use App\Filament\Resources\Shop\Categories\Pages\EditCategory;
use App\Filament\Resources\Shop\Categories\Pages\ListCategories;
use App\Filament\Resources\Shop\Categories\Pages\ViewCategory;
use App\Filament\Resources\Shop\Categories\RelationManagers\ProductsRelationManager;
use App\Filament\Resources\Shop\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Shop\Categories\Schemas\CategoryInfolist;
use App\Filament\Resources\Shop\Categories\Tables\CategoriesTable;
use App\Models\Shop\ShopCategory;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class CategoryResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopCategory::class;

    #[Override]
    protected static ?string $modelLabel = 'Category';

    #[Override]
    protected static ?string $recordTitleAttribute = 'title';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CategoryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoriesTable::configure($table);
    }

    /** @return Builder<ShopCategory> */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ShopCategory> $query */
        $query = parent::getEloquentQuery();

        return $query->withCount([
            'products' => fn (Builder $relation) => $relation->withoutGlobalScopes(),
            'products as live_products',
        ]);
    }

    public static function getRelations(): array
    {
        return [
            ProductsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'view' => ViewCategory::route('/{record}'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
