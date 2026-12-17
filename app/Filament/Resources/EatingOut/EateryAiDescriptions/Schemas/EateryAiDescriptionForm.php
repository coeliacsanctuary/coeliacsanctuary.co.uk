<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryAiDescriptions\Schemas;

use App\Models\EateryAiDescription;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class EateryAiDescriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextEntry::make('eatery')
                    ->state(fn (EateryAiDescription $record): ?string => $record->eatery?->name),

                Textarea::make('description')
                    ->rows(10),
            ]);
    }
}
