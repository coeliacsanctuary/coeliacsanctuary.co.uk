<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderReviews;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Shop\OrderReviews\Pages\ListOrderReviews;
use App\Filament\Resources\Shop\OrderReviews\Tables\OrderReviewsTable;
use App\Models\Shop\ShopOrderReview;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class OrderReviewResource extends BaseResource
{
    #[Override]
    protected static ?string $model = ShopOrderReview::class;

    #[Override]
    protected static ?string $modelLabel = 'Order Review';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return OrderReviewsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrderReviews::route('/'),
        ];
    }
}
