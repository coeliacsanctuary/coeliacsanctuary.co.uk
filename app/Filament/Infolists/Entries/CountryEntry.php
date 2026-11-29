<?php

declare(strict_types=1);

namespace App\Filament\Infolists\Entries;

use App\Models\Shop\ShopOrder;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Contracts\View\View;

class CountryEntry
{
    public static function make(bool $withName = false): TextEntry
    {
        return TextEntry::make('postageCountry.country')
            ->label('Country')
            ->formatStateUsing(fn (ShopOrder $record): View => view('filament.components.country', [
                'country' => $record->postageCountry,
                'withName' => $withName,
            ]));
    }
}
