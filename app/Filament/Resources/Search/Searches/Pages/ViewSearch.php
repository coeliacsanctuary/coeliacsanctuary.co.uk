<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Pages;

use App\Filament\Resources\Search\Searches\Actions\DeleteAiScoringAction;
use App\Filament\Resources\Search\Searches\Schemas\SearchAiScoringForm;
use App\Filament\Resources\Search\Searches\SearchResource;
use App\Filament\Resources\Search\Searches\Widgets\SearchesPerWeekChart;
use App\Models\Search\Search;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Override;

/** @property-read Schema $aiScoringForm */
class ViewSearch extends ViewRecord
{
    #[Override]
    protected static string $resource = SearchResource::class;

    /** @var array<string, mixed>|null */
    public ?array $aiScoringData = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->aiScoringForm->fill($this->search()->aiResponse?->attributesToArray());
    }

    public function aiScoringForm(Schema $schema): Schema
    {
        return SearchAiScoringForm::configure($schema)
            ->statePath('aiScoringData')
            ->model($this->search()->aiResponse);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getInfolistContentComponent(),

                Section::make('AI Scoring')
                    ->key('aiScoring')
                    ->visible(fn (): bool => $this->search()->aiResponse !== null)
                    ->afterHeader([
                        DeleteAiScoringAction::make(),
                    ])
                    ->schema([
                        Form::make([EmbeddedSchema::make('aiScoringForm')])
                            ->livewireSubmitHandler('saveAiScoring')
                            ->footer([
                                Actions::make([
                                    Action::make('saveAiScoring')
                                        ->label('Save AI Scoring')
                                        ->submit('saveAiScoring'),
                                ]),
                            ]),
                    ]),

                Livewire::make(SearchesPerWeekChart::class, fn (): array => ['record' => $this->getRecord()]),

                $this->getRelationManagersContentComponent(),
            ]);
    }

    public function saveAiScoring(): void
    {
        $this->search()->aiResponse?->update($this->aiScoringForm->getState());

        Notification::make()
            ->title('AI scoring saved')
            ->success()
            ->send();
    }

    protected function search(): Search
    {
        $record = $this->getRecord();

        assert($record instanceof Search);

        return $record;
    }
}
