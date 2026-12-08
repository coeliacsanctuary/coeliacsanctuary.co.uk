<?php

declare(strict_types=1);

namespace App\Filament\Schemas\Components;

use App\Enums\Shop\DiscountCodeType;
use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Models\Shop\ShopDiscountCode;
use App\Models\Shop\ShopOrder;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

class DiscountCodeSection
{
    public static function make(): Section
    {
        return Section::make('Discount Code')
            ->columnSpanFull()
            ->columns(4)
            ->visible(fn (ShopOrder $record): bool => $record->discountCode !== null)
            ->schema([
                TextEntry::make('discountCode.name')
                    ->label('Name')
                    ->url(fn (ShopOrder $record): ?string => $record->discountCode === null ? null : DiscountCodeResource::getUrl('view', ['record' => $record->discountCode])),

                TextEntry::make('discountCode.code')->label('Code'),

                TextEntry::make('discountCode.start_at')->label('Start At')->dateTime(),

                TextEntry::make('discountCode.end_at')->label('End At')->dateTime(),

                TextEntry::make('discountCode.type_id')
                    ->label('Type')
                    ->formatStateUsing(fn (DiscountCodeType $state): string => $state === DiscountCodeType::PERCENTAGE ? 'Percentage' : 'Money Deduction'),

                TextEntry::make('discountCode.deduction')
                    ->label('Deduction')
                    ->formatStateUsing(function (int $state, ShopOrder $record): string {
                        /** @var ShopDiscountCode $discountCode */
                        $discountCode = $record->discountCode;

                        if ($discountCode->type_id === DiscountCodeType::PERCENTAGE) {
                            return "{$state}%";
                        }

                        return '£' . number_format($state / 100, 2);
                    }),

                TextEntry::make('discountCode.min_spend')
                    ->label('Min Spend')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'None' : '£' . number_format($state / 100, 2)),
            ]);
    }
}
