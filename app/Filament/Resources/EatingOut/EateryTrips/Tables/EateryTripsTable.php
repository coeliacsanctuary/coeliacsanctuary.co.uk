<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryTrips\Tables;

use App\Models\EatingOut\EateryTrip;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;

class EateryTripsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('key')
                    ->label('Trip')
                    ->searchable()
                    ->formatStateUsing(fn (EateryTrip $record): string => collect([Arr::first($record->points), Arr::last($record->points)])
                        ->map(fn (?array $point): string => explode(',', $point['label'] ?? '')[0])
                        ->join(' → ')),

                TextColumn::make('via_points')
                    ->label('Via Points')
                    ->state(fn (EateryTrip $record): int => max(count($record->points) - 2, 0)),

                TextColumn::make('distance')
                    ->label('Search Distance')
                    ->formatStateUsing(fn (int $state): string => "{$state} miles"),

                TextColumn::make('stop_interval')
                    ->label('Stops')
                    ->state(fn (EateryTrip $record): string => match ($record->stop_interval) {
                        60 => 'Every hour',
                        90 => 'Every 1½ hours',
                        120 => 'Every 2 hours',
                        180 => 'Every 3 hours',
                        default => 'None',
                    }),

                TextColumn::make('route_distance')
                    ->label('Driving Distance')
                    ->formatStateUsing(fn (float $state): string => round($state / 1609.344, 1) . ' miles'),

                TextColumn::make('route_duration')
                    ->label('Driving Time')
                    ->formatStateUsing(fn (float $state): string => intdiv((int) $state, 3600) . 'h ' . (int) round(((int) $state % 3600) / 60) . 'm'),

                TextColumn::make('ai_summary_status')
                    ->label('Summary')
                    ->state(fn (EateryTrip $record): string => $record->ai_summary_status?->name() ?? '-'),

                TextColumn::make('created_at')->dateTime()->sortable(),

                TextColumn::make('last_visited_at')->label('Last Visited At')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('view')
                    ->icon(Heroicon::Eye)
                    ->label('Open trip')
                    ->url(fn (EateryTrip $record): string => route('eating-out.trip-planner.show', ['eateryTrip' => $record]))
                    ->openUrlInNewTab(),
            ]);
    }
}
