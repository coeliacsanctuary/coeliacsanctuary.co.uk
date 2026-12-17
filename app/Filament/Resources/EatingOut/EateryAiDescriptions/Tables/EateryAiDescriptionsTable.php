<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryAiDescriptions\Tables;

use App\Filament\Resources\EatingOut\Eateries\EateryResource;
use App\Filament\Resources\EatingOut\EateryAiDescriptions\Actions\ApproveAiDescriptionAction;
use App\Models\EateryAiDescription;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EateryAiDescriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<EateryAiDescription> $query */
                return $query->with('eatery');
            })
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('eatery.name')
                    ->label('Eatery')
                    ->url(fn (EateryAiDescription $record): string => EateryResource::getUrl('view', ['record' => $record->wheretoeat_id]))
                    ->weight(FontWeight::Bold)
                    ->wrap(),

                TextColumn::make('description')
                    ->wrap(),

                TextColumn::make('old_description')
                    ->label('Old Description')
                    ->state(fn (EateryAiDescription $record): ?string => $record->eatery?->info)
                    ->wrap(),
            ])
            ->recordActions([
                ApproveAiDescriptionAction::make(),

                EditAction::make(),
            ])
            ->toolbarActions([
                ApproveAiDescriptionAction::makeBulk(),
            ]);
    }
}
