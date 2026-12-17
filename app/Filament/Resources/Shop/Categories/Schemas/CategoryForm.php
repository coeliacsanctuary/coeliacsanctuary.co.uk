<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Categories\Schemas;

use App\Filament\Schemas\Components\ImagesSection;
use App\Filament\Schemas\Components\MetasSection;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(200)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                            if (($get('slug') ?? '') !== Str::slug((string) $old)) {
                                return;
                            }

                            $set('slug', Str::slug((string) $state));
                        })
                        ->live(onBlur: true),

                    TextInput::make('slug')
                        ->required()
                        ->maxLength(200)
                        ->regex('/^[a-z0-9-]+$/')
                        ->disabledOn('edit')
                        ->unique(),

                    Textarea::make('description')
                        ->rows(4)
                        ->required(),
                ]),

            MetasSection::make(metaTags: 'meta_keywords')->columnSpanFull(),

            ImagesSection::make()->columnSpanFull(),
        ]);
    }
}
