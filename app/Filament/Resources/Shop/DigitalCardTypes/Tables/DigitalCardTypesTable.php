<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\Tables;

use App\Filament\Resources\Shop\DigitalCardTypes\DigitalCardTypeResource;
use App\Models\Shop\ShopDigitalCardType;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DigitalCardTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (ShopDigitalCardType $record): string => DigitalCardTypeResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),

                TextColumn::make('title')
                    ->searchable(),

                TextColumn::make('category.title')
                    ->label('Physical Category'),

                IconColumn::make('live')->boolean(),

                SpatieMediaLibraryImageColumn::make('image')->collection('primary'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
