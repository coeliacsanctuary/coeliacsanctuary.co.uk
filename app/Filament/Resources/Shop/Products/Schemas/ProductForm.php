<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Schemas;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Filament\Schemas\Components\FaqsSection;
use App\Filament\Schemas\Components\ImagesSection;
use App\Filament\Schemas\Components\MetasSection;
use App\Models\Shop\ShopProduct;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make()
                ->columns(5)
                ->columnSpanFull()
                ->schema([
                    Section::make('Details')
                        ->columnSpan(4)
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

                            Select::make('categories')
                                ->relationship('categories', 'title', fn (Builder $query) => $query->withoutGlobalScopes())
                                ->multiple()
                                ->preload()
                                ->required(),

                            Textarea::make('description')
                                ->rows(3)
                                ->required(),

                            Textarea::make('long_description')
                                ->rows(8)
                                ->required(),
                        ]),

                    Section::make('Settings')
                        ->columnSpan(1)
                        ->schema([
                            Select::make('shipping_method_id')
                                ->label('Shipping Method')
                                ->relationship('shippingMethod', 'shipping_method')
                                ->required(),

                            Toggle::make('pinned')
                                ->helperText('Pin the product to top of category page'),
                        ]),
                ]),

            MetasSection::make(metaTags: 'meta_keywords')->columnSpanFull(),

            ImagesSection::make(additionalImages: fn (): Section => Section::make('Additional Images')
                ->columnSpan(2)
                ->schema([
                    SpatieMediaLibraryFileUpload::make('additional')
                        ->hiddenLabel()
                        ->collection('additional')
                        ->multiple()
                        ->reorderable()
                        ->imagePreviewHeight('176px'),
                ]))->columnSpanFull(),

            Section::make('Variants')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('variants')
                        ->hiddenLabel()
                        ->relationship(modifyQueryUsing: fn (Builder $query) => $query->withoutGlobalScopes())
                        ->schema(ProductVariantForm::components())
                        ->defaultItems(1)
                        ->minItems(1)
                        ->deletable(false)
                        ->reorderable(false)
                        ->addActionLabel('Add variant')
                        ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? $state['title'] : null)
                        ->live(),

                    TextInput::make('variant_title')
                        ->default('Option')
                        ->datalist(['Size', 'Colour'])
                        ->nullable()
                        ->helperText('The label displayed above the variant select, eg, size, colour etc')
                        ->visible(fn (Get $get): bool => count($get('variants') ?? []) > 1),
                ]),

            Section::make('Prices')
                ->columnSpanFull()
                ->description(fn (string $operation): ?string => $operation === 'edit' ? 'Previous prices are hidden, you can see them on the product page.' : null)
                ->schema([
                    Repeater::make('prices')
                        ->hiddenLabel()
                        ->relationship(modifyQueryUsing: fn (Builder $query, ?ShopProduct $record): Builder => $query
                            ->when($record, fn (Builder $query) => $query->whereIn('id', array_keys(ProductResource::priceStatuses($record))))
                            ->reorder()
                            ->orderByDesc('start_at')
                            ->orderByDesc('id'))
                        ->itemLabel(fn (string $key, ?ShopProduct $record): ?HtmlString => static::priceStatusBadge($key, $record))
                        ->schema(ProductPriceForm::components())
                        ->defaultItems(1)
                        ->minItems(1)
                        ->deletable(false)
                        ->reorderable(false)
                        ->addActionLabel('Add price'),
                ]),

            FaqsSection::make()->columnSpanFull(),

            Section::make('Google Merchant')
                ->columnSpanFull()
                ->schema([
                    Toggle::make('google_merchant_enabled')
                        ->label('Sync to Google Merchant')
                        ->default(true)
                        ->helperText('Toggle to include or remove this product from Google Merchant Centre'),
                ]),
        ]);
    }

    protected static function priceStatusBadge(string $key, ?ShopProduct $record): ?HtmlString
    {
        if ( ! $record instanceof ShopProduct || ! str_starts_with($key, 'record-')) {
            return null;
        }

        $status = ProductResource::priceStatuses($record)[(int) Str::after($key, 'record-')] ?? null;

        if ( ! $status) {
            return null;
        }

        return new HtmlString(view('filament.components.price-status-badge', [
            'label' => ucfirst($status),
            'color' => match ($status) {
                'current', 'sale' => 'success',
                'was' => 'warning',
                default => 'info',
            },
        ])->render());
    }
}
