<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryAlerts\Tables;

use App\Filament\Resources\EatingOut\Eateries\EateryResource;
use App\Filament\Resources\EatingOut\EateryAlerts\Actions\CompleteAlertAction;
use App\Filament\Resources\EatingOut\EateryAlerts\Actions\IgnoreAlertAction;
use App\Filament\Resources\EatingOut\EateryAlerts\Actions\IgnoreAlertForSixMonthsAction;
use App\Models\EatingOut\EateryAlert;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EateryAlertsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<EateryAlert> $query */
                $withoutScopes = fn ($query) => $query->withoutGlobalScopes();

                return $query->with([
                    'eatery' => $withoutScopes,
                    'eatery.area' => $withoutScopes,
                    'eatery.town' => $withoutScopes,
                    'eatery.county' => $withoutScopes,
                    'eatery.country' => $withoutScopes,
                ]);
            })
            ->defaultSort(function (Builder $query): Builder {
                /** @var Builder<EateryAlert> $query */
                return $query
                    ->orderByRaw('(completed = 1 or ignored = 1) asc')
                    ->orderByDesc('created_at');
            })
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('eatery_name')
                            ->label('Eatery')
                            ->state(fn (EateryAlert $record): string => $record->eatery->full_name)
                            ->url(fn (EateryAlert $record): string => EateryResource::getUrl('view', ['record' => $record->wheretoeat_id]))
                            ->size(TextSize::Large)
                            ->weight(FontWeight::Bold),

                        TextColumn::make('type')
                            ->badge()
                            ->color('gray')
                            ->alignEnd()
                            ->grow(false),

                        TextColumn::make('status')
                            ->state(fn (EateryAlert $record): string => match (true) {
                                $record->completed => 'Completed',
                                $record->ignored => 'Ignored',
                                default => 'Pending',
                            })
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Completed' => 'success',
                                'Ignored' => 'gray',
                                default => 'danger',
                            })
                            ->alignEnd()
                            ->grow(false),
                    ]),

                    Split::make([
                        TextColumn::make('eatery.website')
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->url(fn (EateryAlert $record): ?string => $record->eatery->website, shouldOpenInNewTab: true)
                            ->color('gray')
                            ->size(TextSize::Small)
                            ->grow(false),

                        TextColumn::make('created_at')
                            ->prefix('Created ')
                            ->dateTime()
                            ->color('gray')
                            ->size(TextSize::Small)
                            ->grow(false),
                    ])->from('md'),

                    TextColumn::make('details')
                        ->wrap(),
                ])->space(3),
            ])
            ->contentGrid(['md' => 1])
            ->filters([
                TernaryFilter::make('completed'),
                TernaryFilter::make('ignored'),
            ])
            ->recordActions([
                CompleteAlertAction::make()->button(),

                ActionGroup::make([
                    IgnoreAlertAction::make(),

                    IgnoreAlertForSixMonthsAction::make(),

                    DeleteAction::make(),
                ])
                    ->label('More')
                    ->icon(Heroicon::OutlinedChevronDown)
                    ->iconPosition(IconPosition::After)
                    ->color('gray')
                    ->button(),
            ]);
    }
}
