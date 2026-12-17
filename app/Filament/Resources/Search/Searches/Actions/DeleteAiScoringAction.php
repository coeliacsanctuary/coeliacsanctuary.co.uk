<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Actions;

use App\Models\Search\Search;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class DeleteAiScoringAction
{
    public static function make(): Action
    {
        return Action::make('deleteAiScoring')
            ->label('Delete AI Scoring')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The next search for this term will ask the AI to score it again.')
            ->action(function (Search $record): void {
                $record->aiResponse?->delete();

                $record->unsetRelation('aiResponse');

                Notification::make()
                    ->title('AI scoring deleted')
                    ->success()
                    ->send();
            });
    }
}
