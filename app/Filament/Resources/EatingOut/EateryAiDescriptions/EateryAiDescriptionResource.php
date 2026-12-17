<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryAiDescriptions;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\EatingOut\EateryAiDescriptions\Pages\ListEateryAiDescriptions;
use App\Filament\Resources\EatingOut\EateryAiDescriptions\Schemas\EateryAiDescriptionForm;
use App\Filament\Resources\EatingOut\EateryAiDescriptions\Tables\EateryAiDescriptionsTable;
use App\Models\EateryAiDescription;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class EateryAiDescriptionResource extends BaseResource
{
    #[Override]
    protected static ?string $model = EateryAiDescription::class;

    #[Override]
    protected static ?string $slug = 'ai-eatery-descriptions';

    #[Override]
    protected static ?string $navigationLabel = 'AI Eatery Descriptions';

    #[Override]
    protected static ?string $modelLabel = 'AI eatery description';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function form(Schema $schema): Schema
    {
        return EateryAiDescriptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EateryAiDescriptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEateryAiDescriptions::route('/'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = EateryAiDescription::query()->count();

        if ($count > 0) {
            return (string) $count;
        }

        return null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }
}
