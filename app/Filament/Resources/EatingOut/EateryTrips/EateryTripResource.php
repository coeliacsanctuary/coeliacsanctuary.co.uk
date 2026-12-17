<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryTrips;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\EatingOut\EateryTrips\Pages\ListEateryTrips;
use App\Filament\Resources\EatingOut\EateryTrips\Tables\EateryTripsTable;
use App\Models\EatingOut\EateryTrip;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class EateryTripResource extends BaseResource
{
    #[Override]
    protected static ?string $model = EateryTrip::class;

    #[Override]
    protected static ?string $modelLabel = 'Trip';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return EateryTripsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEateryTrips::route('/'),
        ];
    }
}
