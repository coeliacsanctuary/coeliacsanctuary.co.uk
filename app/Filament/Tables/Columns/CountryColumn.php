<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use App\Models\Shop\ShopOrder;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Contracts\View\View;

class CountryColumn
{
    public static function make(bool $withName = false): TextColumn
    {
        return TextColumn::make('postageCountry.country')
            ->label('Country')
            ->formatStateUsing(fn (ShopOrder $record): View => view('filament.components.country', [
                'country' => $record->postageCountry,
                'withName' => $withName,
            ]));
    }
}
