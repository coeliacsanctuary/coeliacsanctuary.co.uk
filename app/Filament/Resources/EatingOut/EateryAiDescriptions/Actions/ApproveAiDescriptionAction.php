<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryAiDescriptions\Actions;

use App\Models\EateryAiDescription;
use App\Models\EatingOut\Eatery;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class ApproveAiDescriptionAction
{
    public static function make(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->action(function (EateryAiDescription $record): void {
                self::approve($record);

                Notification::make()
                    ->title('AI description approved')
                    ->success()
                    ->send();
            });
    }

    public static function makeBulk(): BulkAction
    {
        return BulkAction::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                /** @var Collection<int, EateryAiDescription> $records */
                $records->loadMissing('eatery')->each(fn (EateryAiDescription $record) => self::approve($record));

                Notification::make()
                    ->title('AI descriptions approved')
                    ->success()
                    ->send();
            });
    }

    protected static function approve(EateryAiDescription $ai): void
    {
        $eatery = $ai->eatery;

        assert($eatery instanceof Eatery);

        $eatery->update(['info' => $ai->description]);

        $ai->delete();
    }
}
