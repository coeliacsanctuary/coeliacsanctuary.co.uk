<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\MassDiscounts;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\MassDiscounts\Pages\CreateMassDiscount;
use App\Filament\Resources\Shop\MassDiscounts\Pages\EditMassDiscount;
use App\Filament\Resources\Shop\MassDiscounts\Pages\ListMassDiscounts;
use App\Filament\Resources\Shop\MassDiscounts\Schemas\MassDiscountForm;
use App\Filament\Resources\Shop\MassDiscounts\Tables\MassDiscountsTable;
use App\Models\Shop\ShopMassDiscount;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class MassDiscountResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopMassDiscount::class;

    #[Override]
    protected static ?string $modelLabel = 'Mass Discount';

    #[Override]
    protected static ?string $recordTitleAttribute = 'title';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    /** @param ShopMassDiscount $record */
    public static function canEdit(Model $record): bool
    {
        return now()->lessThan($record->start_at);
    }

    public static function form(Schema $schema): Schema
    {
        return MassDiscountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MassDiscountsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMassDiscounts::route('/'),
            'create' => CreateMassDiscount::route('/create'),
            'edit' => EditMassDiscount::route('/{record}/edit'),
        ];
    }
}
