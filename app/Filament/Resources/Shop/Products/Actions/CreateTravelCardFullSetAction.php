<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Actions;

use App\Actions\Shop\CreateTravelCardFullSetAction as ShopCreateTravelCardFullSetAction;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use RuntimeException;
use Throwable;

class CreateTravelCardFullSetAction
{
    public static function make(): Action
    {
        return Action::make('createTravelCardFullSet')
            ->label('Create Travel Card Full Set')
            ->color('gray')
            ->schema([
                TextInput::make('quantity')
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required()
                    ->helperText('The number of full sets to create, each other card will have this number removed from their quantity.'),
            ])
            ->action(function (array $data, ShopCreateTravelCardFullSetAction $createTravelCardFullSetAction): void {
                try {
                    $createTravelCardFullSetAction->handle((int) $data['quantity']);
                } catch (RuntimeException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                } catch (Throwable) {
                    Notification::make()->title('There was an error creating the full sets stock.')->danger()->send();

                    return;
                }

                Notification::make()
                    ->title('Travel card full sets created and all stock updated.')
                    ->success()
                    ->send();
            });
    }
}
