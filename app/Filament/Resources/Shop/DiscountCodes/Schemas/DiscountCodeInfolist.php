<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DiscountCodes\Schemas;

use App\Enums\Shop\DiscountCodeType;
use App\Models\Shop\ShopDiscountCode;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DiscountCodeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('name'),

                    TextEntry::make('code'),

                    TextEntry::make('start_at')->label('Start At')->dateTime(),

                    TextEntry::make('end_at')->label('End At')->dateTime(),

                    TextEntry::make('type_id')
                        ->label('Type')
                        ->formatStateUsing(fn (DiscountCodeType $state): string => $state === DiscountCodeType::PERCENTAGE ? 'Percentage' : 'Money Deduction'),

                    TextEntry::make('deduction')
                        ->formatStateUsing(fn (int $state, ShopDiscountCode $record): string => $record->type_id === DiscountCodeType::PERCENTAGE ? "{$state}%" : '£' . number_format($state / 100, 2)),

                    TextEntry::make('min_spend')
                        ->label('Min Spend')
                        ->formatStateUsing(fn (int $state): string => $state === 0 ? 'None' : '£' . number_format($state / 100, 2)),

                    TextEntry::make('max_claims')
                        ->label('Max Claims')
                        ->formatStateUsing(fn (int $state): string => $state === 0 ? 'None' : (string) $state),
                ]),
        ]);
    }
}
