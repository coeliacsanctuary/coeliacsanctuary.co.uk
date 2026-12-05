<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DiscountCodes\Schemas;

use App\Enums\Shop\DiscountCodeType;
use App\Models\Shop\ShopDiscountCode;
use Carbon\Carbon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DiscountCodeForm
{
    public static function configure(Schema $schema): Schema
    {
        $isMoney = fn (Get $get): bool => (int) $get('type_id') === DiscountCodeType::MONEY->value;
        $hasStarted = fn (?ShopDiscountCode $record): bool => $record instanceof ShopDiscountCode && $record->start_at->isPast();

        return $schema->components([
            Grid::make()
                ->columns(5)
                ->columnSpanFull()
                ->schema([
                    Group::make()
                        ->columnSpan(4)
                        ->schema([
                            Section::make('Details')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('name')
                                        ->required(),

                                    TextInput::make('code')
                                        ->required()
                                        ->unique(),
                                ]),

                            Section::make('Discount')
                                ->columns(2)
                                ->schema([
                                    Select::make('type_id')
                                        ->label('Type')
                                        ->required()
                                        ->default(DiscountCodeType::PERCENTAGE->value)
                                        ->options([
                                            DiscountCodeType::PERCENTAGE->value => 'Percentage',
                                            DiscountCodeType::MONEY->value => 'Money Deduction',
                                        ])
                                        ->live(),

                                    TextInput::make('deduction')
                                        ->required()
                                        ->numeric()
                                        ->integer(fn (Get $get): bool => ! $isMoney($get))
                                        ->minValue(fn (Get $get): float|int => $isMoney($get) ? 0.01 : 1)
                                        ->maxValue(fn (Get $get): ?int => $isMoney($get) ? null : 100)
                                        ->prefix(fn (Get $get): ?string => $isMoney($get) ? '£' : null)
                                        ->suffix(fn (Get $get): ?string => $isMoney($get) ? null : '%')
                                        ->formatStateUsing(function (int|string|null $state, ?ShopDiscountCode $record): int|string|null {
                                            if ($state === null || $state === '' || $record?->type_id !== DiscountCodeType::MONEY) {
                                                return $state;
                                            }

                                            return number_format((int) $state / 100, 2, '.', '');
                                        })
                                        ->dehydrateStateUsing(fn (int|float|string|null $state, Get $get): int => $isMoney($get) ? (int) round((float) $state * 100) : (int) $state),

                                    TextInput::make('min_spend')
                                        ->label('Min Spend')
                                        ->required()
                                        ->numeric()
                                        ->minValue(0)
                                        ->prefix('£')
                                        ->default(0)
                                        ->helperText('Enter 0 for no min spend')
                                        ->formatStateUsing(fn (int|string|null $state): ?string => $state === null || $state === '' ? null : number_format((int) $state / 100, 2, '.', ''))
                                        ->dehydrateStateUsing(fn (int|float|string|null $state): int => (int) round((float) $state * 100)),

                                    TextInput::make('max_claims')
                                        ->label('Max Claims')
                                        ->required()
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->default(0)
                                        ->helperText('Enter 0 for no limit'),
                                ]),
                        ]),

                    Section::make('Dates')
                        ->columnSpan(1)
                        ->schema([
                            DateTimePicker::make('start_at')
                                ->label('Start At')
                                ->required()
                                ->default(fn (): Carbon => now()->startOfDay())
                                ->minDate(fn (): Carbon => now()->startOfDay())
                                ->rule('after_or_equal:today', fn (?ShopDiscountCode $record): bool => ! $hasStarted($record))
                                ->disabled($hasStarted)
                                ->live()
                                ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                                    if ($operation !== 'create' || $state === null) {
                                        return;
                                    }

                                    $set('end_at', Carbon::parse($state)->addWeek()->endOfDay()->toDateTimeString());
                                }),

                            DateTimePicker::make('end_at')
                                ->label('End At')
                                ->required()
                                ->default(fn (): Carbon => now()->addWeek()->endOfDay())
                                ->minDate(fn (Get $get): ?string => $get('start_at'))
                                ->after('start_at'),
                        ]),
                ]),
        ]);
    }
}
