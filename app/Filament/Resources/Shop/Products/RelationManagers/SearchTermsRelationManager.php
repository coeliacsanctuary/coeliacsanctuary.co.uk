<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Models\Shop\ShopProduct;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;

class SearchTermsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'travelCardSearchTerms';

    #[Override]
    protected static ?string $title = 'Search Terms';

    #[Override]
    protected static ?string $modelLabel = 'search term';

    #[Override]
    protected static ?string $recordTitleAttribute = 'term';

    #[Override]
    protected static ?string $inverseRelationship = 'products';

    public function isReadOnly(): bool
    {
        return false;
    }

    /** @param ShopProduct $ownerRecord */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->categories()
            ->withoutGlobalScopes()
            ->whereIn('slug', ['standard-coeliac-travel-cards', 'coeliac-cards'])
            ->exists();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->pivotFields());
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('term')
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('term')->searchable(),

                TextColumn::make('type')->formatStateUsing(fn (string $state): string => Str::headline($state)),

                IconColumn::make('card_show_on_product_page')
                    ->label('Show on Product Page')
                    ->boolean(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...$this->pivotFields(),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make(),
            ]);
    }

    /** @return array<int, Toggle|Select|TextInput> */
    protected function pivotFields(): array
    {
        return [
            Toggle::make('card_show_on_product_page')
                ->label('Show on Product Page Country List')
                ->live(),

            Select::make('card_language')
                ->label('Language')
                ->options(fn (): array => $this->languageOptions())
                ->visible(fn (Get $get): bool => (bool) $get('card_show_on_product_page')),

            TextInput::make('card_score')
                ->label('Priority')
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->helperText('Used to order the countries on the product page, highest first.')
                ->visible(fn (Get $get): bool => (bool) $get('card_show_on_product_page')),
        ];
    }

    /** @return array<string, string> */
    protected function languageOptions(): array
    {
        /** @var ShopProduct $product */
        $product = $this->getOwnerRecord();

        return Str::of($product->title)
            ->before(' Coeliac')
            ->explode(' and ')
            ->map(fn (string $language): string => mb_trim($language))
            ->mapWithKeys(fn (string $language): array => [Str::headline($language) => Str::headline($language)])
            ->put('both', 'Both Languages')
            ->toArray();
    }
}
