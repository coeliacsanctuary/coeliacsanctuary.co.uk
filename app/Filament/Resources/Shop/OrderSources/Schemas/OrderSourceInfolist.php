<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderSources\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderSourceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('source'),

                    TextEntry::make('orders_count')->label('Orders'),
                ]),
        ]);
    }
}
