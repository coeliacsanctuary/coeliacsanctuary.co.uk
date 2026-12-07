<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Holidays\Schemas;

use App\Models\Shop\ShopHoliday;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class HolidayForm
{
    public static function configure(Schema $schema): Schema
    {
        $hasStarted = fn (?ShopHoliday $record): bool => $record instanceof ShopHoliday && $record->start_date->isPast();

        return $schema->components([
            Section::make('Dates')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    DatePicker::make('start_date')
                        ->label('Start Date')
                        ->required()
                        ->default(fn (): Carbon => today())
                        ->minDate(fn (?ShopHoliday $record): ?Carbon => $hasStarted($record) ? null : today())
                        ->disabled($hasStarted)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                            if ($operation !== 'create' || $state === null) {
                                return;
                            }

                            $set('end_date', Carbon::parse($state)->toDateString());
                            $set('ship_on', Carbon::parse($state)->addDay()->toDateString());
                        }),

                    DatePicker::make('end_date')
                        ->label('End Date')
                        ->required()
                        ->default(fn (): Carbon => today())
                        ->minDate(fn (Get $get): ?string => $get('start_date'))
                        ->afterOrEqual('start_date')
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                            if ($operation !== 'create' || $state === null) {
                                return;
                            }

                            $set('ship_on', Carbon::parse($state)->addDay()->toDateString());
                        }),

                    DatePicker::make('ship_on')
                        ->label('Ship On')
                        ->required()
                        ->default(fn (): Carbon => today()->addDay())
                        ->minDate(fn (Get $get): ?string => $get('end_date'))
                        ->afterOrEqual('end_date'),
                ]),
        ]);
    }
}
