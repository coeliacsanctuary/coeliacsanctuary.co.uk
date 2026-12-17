<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\DigitalCards\Pages\CreateDigitalCard;
use App\Filament\Resources\Shop\DigitalCards\Pages\EditDigitalCard;
use App\Filament\Resources\Shop\DigitalCards\Pages\ListDigitalCards;
use App\Filament\Resources\Shop\DigitalCards\Pages\ViewDigitalCard;
use App\Filament\Resources\Shop\DigitalCards\RelationManagers\RecentOrdersRelationManager;
use App\Filament\Resources\Shop\DigitalCards\Schemas\DigitalCardForm;
use App\Filament\Resources\Shop\DigitalCards\Schemas\DigitalCardInfolist;
use App\Filament\Resources\Shop\DigitalCards\Tables\DigitalCardsTable;
use App\Filament\Resources\Shop\Products\RelationManagers\ReviewsRelationManager;
use App\Models\Shop\ShopDigitalCard;
use App\Models\Shop\ShopOrderDigitalItem;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class DigitalCardResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopDigitalCard::class;

    #[Override]
    protected static ?string $modelLabel = 'Digital Card';

    #[Override]
    protected static ?string $recordTitleAttribute = 'title';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    public static function form(Schema $schema): Schema
    {
        return DigitalCardForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DigitalCardInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DigitalCardsTable::configure($table);
    }

    /** @return Builder<ShopDigitalCard> */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ShopDigitalCard> $query */
        $query = parent::getEloquentQuery();

        $withoutScopes = fn ($query) => $query->withoutGlobalScopes();

        return $query->with([
            'price',
            'type' => $withoutScopes,
            'product' => $withoutScopes,
        ]);
    }

    /** @return array<int, string> */
    public static function priceLines(ShopDigitalCard $card): array
    {
        if ( ! $card->price) {
            return ['Shared'];
        }

        return [
            'Individual Price £' . number_format($card->price->price / 100, 2),
            'Physical Bundle Price £' . number_format($card->price->price_with_physical_product / 100, 2),
        ];
    }

    /** @return Builder<ShopOrderDigitalItem> */
    public static function soldItemsQuery(ShopDigitalCard $card, bool $lastMonth = false): Builder
    {
        return $card->orderDigitalItems()
            ->getQuery()
            ->whereRelation('order', fn (Builder $relation) => $relation
                ->whereIn('state_id', [
                    OrderState::PAID,
                    OrderState::READY,
                    OrderState::SHIPPED,
                ])
                ->when($lastMonth, fn (Builder $relation) => $relation->where('created_at', '>', now()->subMonth())));
    }

    public static function getRelations(): array
    {
        return [
            RecentOrdersRelationManager::class,
            ReviewsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDigitalCards::route('/'),
            'create' => CreateDigitalCard::route('/create'),
            'view' => ViewDigitalCard::route('/{record}'),
            'edit' => EditDigitalCard::route('/{record}/edit'),
        ];
    }
}
