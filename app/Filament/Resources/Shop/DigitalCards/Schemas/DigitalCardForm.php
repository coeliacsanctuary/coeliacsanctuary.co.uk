<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Schemas;

use App\Enums\Shop\DigitalCardColor;
use App\Enums\Shop\DigitalCardIcon;
use App\Models\Shop\ShopDigitalCard;
use App\Models\Shop\ShopDigitalCardType;
use App\Models\Shop\ShopProduct;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class DigitalCardForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make()
                ->columns(5)
                ->columnSpanFull()
                ->schema([
                    Group::make()
                        ->columnSpan(4)
                        ->schema([
                            Section::make('Details')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('title')
                                        ->required()
                                        ->maxLength(100)
                                        ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                                            if (($get('slug') ?? '') !== Str::slug((string) $old)) {
                                                return;
                                            }

                                            $set('slug', Str::slug((string) $state));
                                        })
                                        ->live(onBlur: true),

                                    TextInput::make('slug')
                                        ->required()
                                        ->maxLength(100)
                                        ->regex('/^[a-z0-9-]+$/')
                                        ->disabledOn('edit')
                                        ->unique(),

                                    Select::make('type_id')
                                        ->label('Type')
                                        ->relationship('type', 'title', fn (Builder $query) => $query->withoutGlobalScopes())
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(fn (Set $set): mixed => $set('product_id', null))
                                        ->columnSpanFull(),

                                    TextInput::make('language')
                                        ->required()
                                        ->maxLength(50)
                                        ->placeholder('Spanish'),

                                    TextInput::make('native_language')
                                        ->required()
                                        ->maxLength(50)
                                        ->placeholder('Español'),
                                ]),

                            Section::make('Pricing')
                                ->schema([
                                    Toggle::make('shared_price')
                                        ->label('Use Shared Digital Card Price')
                                        ->live()
                                        ->dehydrated(false)
                                        ->afterStateHydrated(fn (Toggle $component, ?ShopDigitalCard $record): Toggle => $component->state($record?->price()->doesntExist() ?? true)),

                                    Group::make()
                                        ->relationship('price', condition: fn (Get $get): bool => ! $get('shared_price'))
                                        ->saveRelationshipsWhenHidden()
                                        ->hidden(fn (Get $get): bool => (bool) $get('shared_price'))
                                        ->columns(2)
                                        ->schema([
                                            static::moneyInput('price')
                                                ->label('Price')
                                                ->required(),

                                            static::moneyInput('price_with_physical_product')
                                                ->label('Extra price when bought with physical product')
                                                ->required()
                                                ->visible(fn (Get $get): bool => (bool) $get('../enable_physical_addons')),
                                        ]),
                                ]),
                        ]),

                    Section::make('Settings')
                        ->columnSpan(1)
                        ->schema([
                            Toggle::make('live'),

                            Toggle::make('enable_physical_addons')
                                ->label('Has Linked Product')
                                ->live()
                                ->afterStateUpdated(function (Set $set, ?bool $state): void {
                                    if ($state) {
                                        return;
                                    }

                                    $set('product_id', null);
                                }),

                            Select::make('product_id')
                                ->label('Physical Product')
                                ->relationship('product', 'title', fn (Builder $query, Get $get): Builder => static::linkableProducts($query, $get('type_id')))
                                ->searchable()
                                ->preload()
                                ->nullable()
                                ->visible(fn (Get $get): bool => (bool) $get('enable_physical_addons'))
                                ->disabled(fn (Get $get): bool => blank($get('type_id')))
                                ->dehydratedWhenHidden(),
                        ]),
                ]),

            Section::make('Card Content')
                ->description('What the customer is buying, in the native language')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('card_title')
                        ->label('Title')
                        ->required()
                        ->maxLength(256)
                        ->placeholder('Gluten Free Travel Card'),

                    Textarea::make('card_intro')
                        ->label('Intro Paragraph')
                        ->required()
                        ->rows(3)
                        ->placeholder('I have Coeliac Disease and follow a strict gluten free diet. I cannot eat any foods which contain gluten, small amounts can make me sick.'),

                    Grid::make(2)->schema([
                        static::eatSection(
                            heading: "Can't Eat",
                            prefix: 'cant_eat',
                            colour: DigitalCardColor::RED,
                            icon: DigitalCardIcon::CROSS,
                            labelPlaceholder: 'I can not eat',
                            itemsPlaceholder: 'Wheat, durum, semolina, couscous, bulgur, rye, barley, oats',
                        ),

                        static::eatSection(
                            heading: 'Can Eat',
                            prefix: 'can_eat',
                            colour: DigitalCardColor::GREEN,
                            icon: DigitalCardIcon::TICK,
                            labelPlaceholder: 'I can eat',
                            itemsPlaceholder: 'Fruit and vegetables, meat and fish, rice, potatoes, corn, egg, cheese, milk, beans and nuts',
                        ),
                    ]),

                    Textarea::make('card_outro')
                        ->label('Outro Paragraph')
                        ->required()
                        ->rows(3)
                        ->placeholder('Cross contamination is also an issue, please prepare gluten free separate. Cooking my food in fryers also used for gluten containing products, sharing toasters and preparing food on contaminated surfaces can all make me very sick.'),

                    TextInput::make('card_thank_you')
                        ->label('Thank you line')
                        ->required()
                        ->maxLength(256)
                        ->placeholder('Thank you for helping me eat safely.'),
                ]),
        ]);
    }

    /**
     * @param  Builder<ShopProduct>  $query
     * @return Builder<ShopProduct>
     */
    public static function linkableProducts(Builder $query, int|string|BackedEnum|null $typeId): Builder
    {
        if ($typeId instanceof BackedEnum) {
            $typeId = $typeId->value;
        }

        if (blank($typeId)) {
            return $query->whereRaw('1 = 0');
        }

        $type = ShopDigitalCardType::query()->withoutGlobalScopes()->findOrFail((int) $typeId);

        return $query
            ->whereRelation('categories', fn (Builder $relation) => $relation->where('category_id', $type->category_id))
            ->whereHas('variants', fn (Builder $relation) => $relation->where('live', true));
    }

    protected static function moneyInput(string $name): TextInput
    {
        return TextInput::make($name)
            ->prefix('£')
            ->numeric()
            ->minValue(0)
            ->formatStateUsing(fn (int|string|null $state): ?string => $state === null || $state === '' ? null : number_format((int) $state / 100, 2, '.', ''))
            ->dehydrateStateUsing(fn (int|float|string|null $state): int => (int) round((float) $state * 100));
    }

    protected static function eatSection(string $heading, string $prefix, DigitalCardColor $colour, DigitalCardIcon $icon, string $labelPlaceholder, string $itemsPlaceholder): Section
    {
        return Section::make($heading)
            ->columns(2)
            ->schema([
                Select::make("{$prefix}_colour")
                    ->label('Section Colour')
                    ->options(DigitalCardColor::class)
                    ->default($colour)
                    ->required(),

                Select::make("{$prefix}_icon")
                    ->label('Icon')
                    ->options(DigitalCardIcon::class)
                    ->default($icon)
                    ->required(),

                TextInput::make("{$prefix}_label")
                    ->label('Label')
                    ->required()
                    ->maxLength(50)
                    ->placeholder($labelPlaceholder)
                    ->columnSpanFull(),

                TextInput::make("{$prefix}_items")
                    ->label('Items')
                    ->required()
                    ->placeholder($itemsPlaceholder)
                    ->columnSpanFull(),
            ]);
    }
}
