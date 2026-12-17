<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderSources\Tables;

use App\Builders\Shop\ShopSourceBuilder;
use App\Filament\Resources\Shop\OrderSources\OrderSourceResource;
use App\Models\Shop\ShopSource;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class OrderSourcesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var ShopSourceBuilder $query */
                return $query->withoutOtherAnswers();
            })
            ->recordUrl(fn (ShopSource $record): string => OrderSourceResource::getUrl('view', ['record' => $record]))
            ->defaultSort('orders_count', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),

                TextColumn::make('source')->searchable(),

                TextColumn::make('orders_count')
                    ->label('Orders')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('order_date')
                    ->schema([
                        Select::make('period')
                            ->label('Order date')
                            ->options([
                                'this_month' => 'This month',
                                'this_year' => 'This year',
                                'last_12_months' => 'Last 12 months',
                                'all_time' => 'All time',
                            ])
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                [$from, $until] = match ($state) {
                                    'this_month' => [now()->startOfMonth(), now()],
                                    'this_year' => [now()->startOfYear(), now()],
                                    'last_12_months' => [now()->subYear(), now()],
                                    default => [null, null],
                                };

                                $set('from', $from?->toDateString());
                                $set('until', $until?->toDateString());
                            }),

                        DatePicker::make('from'),

                        DatePicker::make('until'),
                    ])
                    ->baseQuery(function (Builder $query, array $data): Builder {
                        /** @var ShopSourceBuilder $query */
                        return $query->withOrdersCount(
                            filled($data['from'] ?? null) ? Carbon::parse($data['from']) : null,
                            filled($data['until'] ?? null) ? Carbon::parse($data['until']) : null,
                        );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (filled($data['from'] ?? null)) {
                            $indicators[] = Indicator::make('Orders from ' . Carbon::parse($data['from'])->toFormattedDateString())
                                ->removeField('from');
                        }

                        if (filled($data['until'] ?? null)) {
                            $indicators[] = Indicator::make('Orders until ' . Carbon::parse($data['until'])->toFormattedDateString())
                                ->removeField('until');
                        }

                        return $indicators;
                    }),
            ]);
    }
}
