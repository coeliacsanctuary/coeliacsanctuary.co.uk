<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('title'),

                    TextEntry::make('slug'),

                    TextEntry::make('shippingMethod.shipping_method')->label('Shipping Method'),

                    TextEntry::make('variant_title')->placeholder('-'),

                    TextEntry::make('description')->html()->columnSpanFull(),

                    TextEntry::make('long_description')->html()->columnSpanFull(),
                ]),

            Section::make('Metas')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->schema([
                    TextEntry::make('meta_keywords')->label('Meta Tags'),

                    TextEntry::make('meta_description'),
                ]),

            Section::make('Images')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->columns(3)
                ->schema([
                    SpatieMediaLibraryImageEntry::make('primary')
                        ->label('Header Image')
                        ->collection('primary')
                        ->placeholder('-'),

                    SpatieMediaLibraryImageEntry::make('social')
                        ->label('Social Image')
                        ->collection('social')
                        ->placeholder('-'),

                    SpatieMediaLibraryImageEntry::make('additional')
                        ->label('Additional Images')
                        ->collection('additional')
                        ->placeholder('-'),
                ]),

            Section::make('FAQs')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->schema([
                    RepeatableEntry::make('faqs')
                        ->hiddenLabel()
                        ->placeholder('No FAQs')
                        ->schema([
                            TextEntry::make('question')->weight('bold'),

                            TextEntry::make('answer'),
                        ]),
                ]),

            Section::make('Google Merchant')
                ->columnSpanFull()
                ->schema([
                    IconEntry::make('google_merchant_enabled')
                        ->label('Sync to Google Merchant')
                        ->boolean(),
                ]),
        ]);
    }
}
