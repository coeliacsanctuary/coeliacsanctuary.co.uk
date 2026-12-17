<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalOrders\Schemas;

use App\Filament\RelationManagers\Shop\DigitalItemsRelationManager;
use App\Filament\RelationManagers\Shop\RefundsRelationManager;
use App\Filament\Resources\Shop\DigitalOrders\Pages\ViewDigitalOrder;
use App\Filament\Schemas\Components\CustomerSection;
use App\Filament\Schemas\Components\DiscountCodeSection;
use App\Filament\Schemas\Components\PaymentSection;
use App\Models\Shop\ShopOrder;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DigitalOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('order_key')->label('Order ID'),

                    TextEntry::make('payment.created_at')->label('Order Date')->dateTime(),
                ]),

            self::relationManager(DigitalItemsRelationManager::class),

            CustomerSection::make(),

            DiscountCodeSection::make(),

            PaymentSection::make(),

            self::relationManager(RefundsRelationManager::class),
        ]);
    }

    /** @param class-string<RelationManager> $relationManager */
    protected static function relationManager(string $relationManager): Livewire
    {
        return Livewire::make($relationManager, fn (ShopOrder $record): array => [
            'ownerRecord' => $record,
            'pageClass' => ViewDigitalOrder::class,
        ])
            ->key(class_basename($relationManager))
            ->columnSpanFull();
    }
}
