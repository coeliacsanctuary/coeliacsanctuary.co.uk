<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Actions\Shop\UpdateOrderItemAction;
use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ItemsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'items';

    #[Override]
    protected static ?string $title = 'Items';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<ShopOrderItem> $query */
                $withoutScopes = fn ($query) => $query->withoutGlobalScopes();

                return $query->with([
                    'product' => $withoutScopes,
                    'variant' => $withoutScopes,
                    'product.media',
                ]);
            })
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                ImageColumn::make('image')
                    ->getStateUsing(fn (ShopOrderItem $record): string => $record->product->main_image)
                    ->imageSize(92),

                TextColumn::make('product.title')->label('Product'),

                TextColumn::make('variant.title')->label('Variant'),

                TextColumn::make('quantity')->numeric(),

                TextColumn::make('product_price')->label('Line Price')->money('GBP', divideBy: 100),

                TextColumn::make('subtotal')
                    ->getStateUsing(fn (ShopOrderItem $record): int => $record->product_price * $record->quantity)
                    ->money('GBP', divideBy: 100),
            ])
            ->recordActions([
                EditAction::make()
                    ->fillForm(fn (ShopOrderItem $record): array => [
                        'product_id' => $record->product_id,
                        'product_variant_id' => $record->product_variant_id,
                        'quantity' => $record->quantity,
                        'product_price' => number_format($record->product_price / 100, 2, '.', ''),
                    ])
                    ->schema(fn (ShopOrderItem $record): array => [
                        Select::make('product_id')
                            ->label('Product')
                            ->helperText('Note, only products in the same category are shown')
                            ->options(fn (): array => ShopProduct::query()
                                ->whereHas('categories', fn (Builder $query) => $query->whereIn('category_id', $record->product->categories()->pluck('id')))
                                ->orderBy('title')
                                ->pluck('title', 'id')
                                ->all())
                            ->required()
                            ->disabled( ! $this->isEditable()),

                        Select::make('product_variant_id')
                            ->label('Variant')
                            ->options(fn (): array => ShopProductVariant::query()
                                ->withoutGlobalScopes()
                                ->where('product_id', $record->product_id)
                                ->pluck('title', 'id')
                                ->all())
                            ->visible($record->product->variants()->withoutGlobalScopes()->first()?->title !== '')
                            ->disabled( ! $this->isEditable()),

                        TextInput::make('quantity')->label('Quantity')->disabled(),

                        TextInput::make('product_price')->label('Line Price')->prefix('£')->disabled(),
                    ])
                    ->using(function (ShopOrderItem $record, array $data, UpdateOrderItemAction $updateOrderItemAction): ShopOrderItem {
                        if ( ! $this->isEditable()) {
                            return $record;
                        }

                        /** @var ShopProduct $product */
                        $product = ShopProduct::query()->withoutGlobalScopes()->findOrFail($data['product_id']);

                        $variant = isset($data['product_variant_id'])
                            ? ShopProductVariant::query()->withoutGlobalScopes()->find((int) $data['product_variant_id'])
                            : null;

                        $updateOrderItemAction->handle($record, $product, $variant);

                        return $record;
                    }),
            ]);
    }

    protected function isEditable(): bool
    {
        /** @var ShopOrder $order */
        $order = $this->getOwnerRecord();

        return in_array($order->state_id, [OrderState::PAID, OrderState::READY], true);
    }
}
