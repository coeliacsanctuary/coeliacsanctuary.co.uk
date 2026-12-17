<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Holidays;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\Holidays\Pages\CreateHoliday;
use App\Filament\Resources\Shop\Holidays\Pages\EditHoliday;
use App\Filament\Resources\Shop\Holidays\Pages\ListHolidays;
use App\Filament\Resources\Shop\Holidays\Schemas\HolidayForm;
use App\Filament\Resources\Shop\Holidays\Tables\HolidaysTable;
use App\Models\Shop\ShopHoliday;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class HolidayResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopHoliday::class;

    #[Override]
    protected static ?string $modelLabel = 'Holiday';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    /** @param ShopHoliday|null $record */
    public static function getRecordTitle(?Model $record): string
    {
        if ( ! $record instanceof ShopHoliday) {
            return static::getModelLabel();
        }

        return $record->start_date->format('jS M Y') . ' - ' . $record->end_date->format('jS M Y');
    }

    /** @param ShopHoliday $record */
    public static function canEdit(Model $record): bool
    {
        return today()->lessThanOrEqualTo($record->end_date);
    }

    public static function form(Schema $schema): Schema
    {
        return HolidayForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HolidaysTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHolidays::route('/'),
            'create' => CreateHoliday::route('/create'),
            'edit' => EditHoliday::route('/{record}/edit'),
        ];
    }
}
