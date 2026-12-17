<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Filament\Resources\Shop\Products\Schemas\ProductPriceForm;
use App\Filament\Resources\Shop\Products\Tables\ProductPricesTable;
use App\Models\Shop\ShopPrice;
use App\Models\Shop\ShopProduct;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Override;

class PricesRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'prices';

    #[Override]
    protected static ?string $title = 'Prices';

    #[Override]
    protected static ?string $modelLabel = 'price';

    /** @var array<int, string>|null */
    protected ?array $priceStatuses = null;

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return ProductPriceForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return ProductPricesTable::configure($table, fn (): array => $this->priceStatuses())
            ->headerActions([
                CreateAction::make()
                    ->modalWidth(Width::FourExtraLarge)
                    ->after(fn () => $this->saved()),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth(Width::FourExtraLarge)
                    ->hidden(fn (ShopPrice $record): bool => ! array_key_exists($record->id, $this->priceStatuses()))
                    ->after(fn () => $this->saved()),
            ]);
    }

    /** @return array<int, string> */
    protected function priceStatuses(): array
    {
        return $this->priceStatuses ??= ProductResource::priceStatuses($this->product());
    }

    protected function saved(): void
    {
        $this->priceStatuses = null;

        ProductResource::syncToGoogleMerchant($this->product());
    }

    protected function product(): ShopProduct
    {
        /** @var ShopProduct $product */
        $product = $this->getOwnerRecord();

        return $product;
    }
}
