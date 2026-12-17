<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderSources\Widgets;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopSource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Override;

class OtherAnswersWidget extends TableWidget
{
    #[Override]
    protected int|string|array $columnSpan = 'full';

    #[Override]
    protected static ?string $heading = 'Other answers';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ShopOrder::query()
                ->withoutGlobalScopes()
                ->whereHas('sources', fn (Builder $query) => $query->where('source', 'Other')->orWhereLike('source', 'Other (%'))
                ->with(['payment', 'sources']))
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->recordUrl(fn (ShopOrder $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('answer')
                    ->label('Answer')
                    ->getStateUsing(function (ShopOrder $record): string {
                        /** @var ShopSource|null $source */
                        $source = $record->sources->first(fn (ShopSource $source): bool => str_starts_with($source->source, 'Other ('));

                        if ( ! $source) {
                            return '-';
                        }

                        return Str::of($source->source)->after('Other (')->beforeLast(')')->trim()->toString();
                    }),

                TextColumn::make('order_key')->label('Order ID'),

                TextColumn::make('payment.created_at')->label('Order Date')->dateTime(),
            ]);
    }
}
