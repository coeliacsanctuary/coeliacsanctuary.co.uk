<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Schemas;

use App\Filament\Infolists\Entries\CountryEntry;
use App\Filament\RelationManagers\Shop\DigitalItemsRelationManager;
use App\Filament\RelationManagers\Shop\RefundsRelationManager;
use App\Filament\Resources\Shop\Orders\Actions\ViewDispatchSlipAction;
use App\Filament\Resources\Shop\Orders\Pages\ViewOrder;
use App\Filament\Resources\Shop\Orders\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\SourcesRelationManager;
use App\Filament\Schemas\Components\CustomerSection;
use App\Filament\Schemas\Components\DiscountCodeSection;
use App\Filament\Schemas\Components\PaymentSection;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopShippingAddress;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('order_key')->label('Order ID'),

                    TextEntry::make('payment.created_at')->label('Order Date')->dateTime(),

                    IconEntry::make('has_digital_items')->label('Has Digital Cards')->boolean(),

                    CountryEntry::make(withName: true),

                    ViewEntry::make('shipped')
                        ->label('Shipped')
                        ->view('filament.infolists.entries.shipped-entry'),

                    Actions::make([
                        ViewDispatchSlipAction::make()->button()->color('gray'),
                    ]),
                ]),

            self::relationManager(ItemsRelationManager::class),

            self::relationManager(DigitalItemsRelationManager::class),

            CustomerSection::make(),

            self::address(),

            DiscountCodeSection::make(),

            PaymentSection::make(),

            self::relationManager(ReviewsRelationManager::class),

            self::relationManager(SourcesRelationManager::class),

            self::relationManager(RefundsRelationManager::class),
        ]);
    }

    /** @param class-string<RelationManager> $relationManager */
    protected static function relationManager(string $relationManager): Livewire
    {
        return Livewire::make($relationManager, fn (ShopOrder $record): array => [
            'ownerRecord' => $record,
            'pageClass' => ViewOrder::class,
        ])
            ->key(class_basename($relationManager))
            ->columnSpanFull();
    }

    protected static function address(): Section
    {
        return Section::make('Address')
            ->key('address-section')
            ->columnSpanFull()
            ->columns(3)
            ->afterHeader([
                Action::make('editAddress')
                    ->label('Edit Address')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->visible(fn (ShopOrder $record): bool => $record->address !== null)
                    ->fillForm(fn (ShopOrder $record): array => $record->address?->only(['line_1', 'line_2', 'line_3', 'town', 'county', 'postcode']) ?? [])
                    ->schema([
                        TextInput::make('line_1')->label('Line 1')->required(),

                        TextInput::make('line_2')->label('Line 2'),

                        TextInput::make('line_3')->label('Line 3'),

                        TextInput::make('town')->label('Town')->required(),

                        TextInput::make('county')->label('County'),

                        TextInput::make('postcode')->label('Postcode')->required(),
                    ])
                    ->action(function (ShopOrder $record, array $data): void {
                        /** @var ShopShippingAddress $address */
                        $address = $record->address;

                        $address->update($data);

                        Notification::make()->title('Address updated')->success()->send();
                    }),
            ])
            ->schema([
                TextEntry::make('address.line_1')->label('Line 1'),

                TextEntry::make('address.line_2')->label('Line 2'),

                TextEntry::make('address.line_3')->label('Line 3'),

                TextEntry::make('address.town')->label('Town'),

                TextEntry::make('address.county')->label('County'),

                TextEntry::make('address.postcode')->label('Postcode'),
            ]);
    }
}
