<?php

declare(strict_types=1);

namespace App\Filament\Schemas\Components;

use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class CustomerSection
{
    public static function make(): Section
    {
        return Section::make('Customer')
            ->key('customer-section')
            ->columnSpanFull()
            ->columns(3)
            ->afterHeader([
                Action::make('editCustomer')
                    ->label('Edit Customer')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->visible(fn (ShopOrder $record): bool => $record->customer !== null)
                    ->fillForm(fn (ShopOrder $record): array => $record->customer?->only(['name', 'email', 'phone']) ?? [])
                    ->schema([
                        TextInput::make('name')->label('Name'),

                        TextInput::make('email')->label('Email'),

                        TextInput::make('phone')->label('Phone'),
                    ])
                    ->action(function (ShopOrder $record, array $data): void {
                        /** @var ShopCustomer $customer */
                        $customer = $record->customer;

                        $customer->update($data);

                        Notification::make()->title('Customer updated')->success()->send();
                    }),
            ])
            ->schema([
                TextEntry::make('customer.name')->label('Name'),

                TextEntry::make('customer.email')->label('Email'),

                TextEntry::make('customer.phone')->label('Phone'),
            ]);
    }
}
