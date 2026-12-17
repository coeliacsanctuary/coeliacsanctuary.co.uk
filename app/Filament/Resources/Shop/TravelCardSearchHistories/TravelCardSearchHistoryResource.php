<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\TravelCardSearchHistories;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\TravelCardSearchHistories\Pages\ListTravelCardSearchHistories;
use App\Filament\Resources\Shop\TravelCardSearchHistories\Tables\TravelCardSearchHistoriesTable;
use App\Models\Shop\TravelCardSearchTermHistory;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class TravelCardSearchHistoryResource extends BaseResource
{
    #[Override]
    protected static ?string $model = TravelCardSearchTermHistory::class;

    #[Override]
    protected static ?string $modelLabel = 'Travel Card Search History';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return TravelCardSearchHistoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTravelCardSearchHistories::route('/'),
        ];
    }
}
