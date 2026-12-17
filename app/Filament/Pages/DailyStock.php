<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\Shop\GetDailyStockAction;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Override;

class DailyStock extends Page
{
    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    #[Override]
    protected static ?string $title = 'Daily Stock';

    /** @var array<string, array<int, array{title: string, quantity: int}>> */
    public array $categories = [];

    public function mount(GetDailyStockAction $getDailyStockAction): void
    {
        $this->categories = $getDailyStockAction->handle()->toArray();
    }

    public function content(Schema $schema): Schema
    {
        if ($this->categories === []) {
            return $schema->components([
                Text::make('No orders waiting to be packed'),
            ]);
        }

        return $schema->components(collect($this->categories)
            ->map(fn (array $items, string $category): Section => Section::make($category)
                ->schema(collect($items)
                    ->map(fn (array $item): Text => Text::make("{$item['title']} - {$item['quantity']}"))
                    ->all()))
            ->values()
            ->all());
    }
}
