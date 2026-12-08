<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\MassDiscounts\Schemas;

use App\Models\Shop\ShopCategory;
use Carbon\Carbon;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MassDiscountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('title')->required(),

                    TextInput::make('percentage')
                        ->numeric()
                        ->suffix('%')
                        ->minValue(1)
                        ->maxValue(100)
                        ->required(),

                    DateTimePicker::make('start_at')
                        ->label('Start At')
                        ->required()
                        ->default(fn (): Carbon => now()->addDay())
                        ->minDate(fn (): Carbon => now())
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state === null) {
                                return;
                            }

                            $set('end_at', Carbon::parse($state)->addWeek()->endOfDay()->toDateTimeString());
                        }),

                    DateTimePicker::make('end_at')
                        ->label('End At')
                        ->required()
                        ->default(fn (): Carbon => now()->addDay()->addWeek()->endOfDay())
                        ->minDate(fn (Get $get): ?string => $get('start_at'))
                        ->after('start_at'),
                ]),

            Section::make('Assigned Categories')
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('assignedCategories')
                        ->hiddenLabel()
                        ->relationship('assignedCategories')
                        ->options(fn (): array => ShopCategory::query()
                            ->pluck('title', 'id')
                            ->map(fn (string $title): string => Str::title($title))
                            ->all())
                        ->columns(4),
                ]),
        ]);
    }
}
