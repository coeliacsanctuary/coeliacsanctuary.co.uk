<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\EatingOut\ImportNationwideBranchesAction;
use App\Imports\WteNationwideImport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Override;

/**
 * @property-read Schema $form
 */
class NationwideBranchImport extends Page implements HasTable
{
    use InteractsWithTable;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    #[Override]
    protected static ?string $title = 'Nationwide Branch Import';

    public string $step = 'upload';

    /** @var array<string, mixed> | null */
    public ?array $data = [];

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    /** @var array{total?: int, rejected?: int, processed?: int, added?: int, failed?: int, errors?: array<string, string>} */
    public array $summary = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('csv')
                    ->label('CSV')
                    ->required()
                    ->acceptedFileTypes(['text/csv', 'text/plain'])
                    ->storeFiles(false),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('process')
                ->footer([
                    Actions::make([
                        Action::make('process')
                            ->label('Submit')
                            ->submit('process'),
                    ])->key('form-actions'),
                ])
                ->visible(fn (): bool => $this->step === 'upload'),

            EmbeddedTable::make()
                ->visible(fn (): bool => $this->step === 'check'),

            Actions::make([
                Action::make('add')
                    ->label('Add Verified Places')
                    ->size('lg')
                    ->action(function (ImportNationwideBranchesAction $importNationwideBranchesAction): void {
                        $this->summary = $importNationwideBranchesAction->handle(collect($this->items));
                        $this->step = 'complete';
                    }),
            ])
                ->key('add-actions')
                ->visible(fn (): bool => $this->step === 'check'),

            Section::make('Import Complete')
                ->schema([
                    Text::make(fn (): string => 'Total Items Sent: ' . ($this->summary['total'] ?? 0)),
                    Text::make(fn (): string => 'Total Items Rejected (Import not valid): ' . ($this->summary['rejected'] ?? 0)),
                    Text::make(fn (): string => 'Total Items Processed: ' . ($this->summary['processed'] ?? 0)),
                    Text::make(fn (): string => 'Places Added: ' . ($this->summary['added'] ?? 0)),
                    Text::make(fn (): string => 'Failures: ' . ($this->summary['failed'] ?? 0)),
                ])
                ->visible(fn (): bool => $this->step === 'complete'),

            Section::make('Failures')
                ->schema(fn (): array => collect($this->summary['errors'] ?? [])
                    ->map(fn (string $message, string $name): Text => Text::make(new HtmlString('<strong>' . e($name) . '</strong> - ' . e($message)))->color('danger'))
                    ->values()
                    ->all())
                ->visible(fn (): bool => $this->step === 'complete' && ($this->summary['failed'] ?? 0) > 0),
        ]);
    }

    public function process(): void
    {
        /** @var array{csv: TemporaryUploadedFile} $data */
        $data = $this->form->getState();

        $importer = new WteNationwideImport();

        $csv = $importer->toCollection($data['csv']);

        $this->items = $importer->collection($csv->firstOrFail())
            ->values()
            ->mapWithKeys(fn ($item, int $index): array => [$index + 1 => $item->toArray()])
            ->all();

        $this->step = 'check';
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->items)
            ->paginated(false)
            ->recordClasses(fn (array $record): ?string => $record['error'] ? 'bg-danger-50 dark:bg-danger-950' : null)
            ->columns([
                TextColumn::make('message')
                    ->label('Error')
                    ->color('danger')
                    ->weight(FontWeight::Bold)
                    ->wrap(),
                TextColumn::make('wheretoeat_id')
                    ->label('WTE ID'),
                TextColumn::make('name')
                    ->label('Name')
                    ->wrap(),
                TextColumn::make('area')
                    ->label('Area')
                    ->state(fn (array $record): string => $record['area']['name'] ? "{$record['area']['name']} - ({$record['area']['id']})" : ''),
                TextColumn::make('town')
                    ->label('Town')
                    ->state(fn (array $record): string => "{$record['town']['name']} - ({$record['town']['id']})"),
                TextColumn::make('county')
                    ->label('County')
                    ->state(fn (array $record): string => "{$record['county']['name']} - ({$record['county']['id']})"),
                TextColumn::make('country')
                    ->label('Country')
                    ->state(fn (array $record): string => "{$record['country']['name']} - ({$record['country']['id']})"),
                TextColumn::make('address')
                    ->label('Address')
                    ->state(fn (array $record): HtmlString => new HtmlString(nl2br(e($record['address']['formatted']))))
                    ->html(),
                TextColumn::make('latlng')
                    ->label('Lat / Lng')
                    ->state(fn (array $record): string => "{$record['lat']}, {$record['lng']}"),
                TextColumn::make('live')
                    ->label('Live')
                    ->state(fn (array $record): string => $record['live'] ? 'Yes' : 'No'),
            ]);
    }
}
