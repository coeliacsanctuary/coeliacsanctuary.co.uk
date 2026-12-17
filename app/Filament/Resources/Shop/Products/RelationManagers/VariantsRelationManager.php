<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Filament\Resources\Shop\Products\Schemas\ProductVariantForm;
use App\Filament\Resources\Shop\Products\Tables\ProductVariantsTable;
use App\Models\Shop\ShopProduct;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Override;

class VariantsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'variants';

    #[Override]
    protected static ?string $title = 'Variants';

    #[Override]
    protected static ?string $modelLabel = 'variant';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return ProductVariantForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return ProductVariantsTable::configure($table)
            ->headerActions([
                CreateAction::make()
                    ->modalWidth(Width::FourExtraLarge)
                    ->after(fn () => $this->syncToGoogleMerchant()),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth(Width::FourExtraLarge)
                    ->after(fn () => $this->syncToGoogleMerchant()),
            ]);
    }

    protected function syncToGoogleMerchant(): void
    {
        /** @var ShopProduct $product */
        $product = $this->getOwnerRecord();

        ProductResource::syncToGoogleMerchant($product);
    }
}
