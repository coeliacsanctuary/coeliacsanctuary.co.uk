<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EaterySearches;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\EatingOut\EaterySearches\Pages\ListEaterySearches;
use App\Filament\Resources\EatingOut\EaterySearches\Tables\EaterySearchesTable;
use App\Models\EatingOut\EaterySearchTerm;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class EaterySearchResource extends BaseResource
{
    #[Override]
    protected static ?string $model = EaterySearchTerm::class;

    #[Override]
    protected static ?string $modelLabel = 'Eatery Search';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return EaterySearchesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEaterySearches::route('/'),
        ];
    }
}
