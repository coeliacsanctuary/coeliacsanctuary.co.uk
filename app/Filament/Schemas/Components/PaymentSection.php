<?php

declare(strict_types=1);

namespace App\Filament\Schemas\Components;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

class PaymentSection
{
    public static function make(): Section
    {
        return Section::make('Payment')
            ->columnSpanFull()
            ->columns(6)
            ->schema([
                TextEntry::make('payment.subtotal')->label('Subtotal')->money('GBP', divideBy: 100),

                TextEntry::make('payment.discount')->label('Discount')->money('GBP', divideBy: 100),

                TextEntry::make('payment.postage')->label('Postage')->money('GBP', divideBy: 100),

                TextEntry::make('payment.total')->label('Total')->money('GBP', divideBy: 100),

                TextEntry::make('payment.fee')->label('Fee')->money('GBP', divideBy: 100),

                TextEntry::make('payment.payment_type_id')->label('Payment Type'),
            ]);
    }
}
