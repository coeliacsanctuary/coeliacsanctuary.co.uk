<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryCounties\RelationManagers;

use App\Filament\Resources\EatingOut\EateryTowns\EateryTownResource;
use App\Models\EatingOut\EateryCounty;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

class TownsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'towns';

    #[Override]
    protected static ?string $relatedResource = EateryTownResource::class;

    #[Override]
    protected static ?string $title = 'Towns';

    public function table(Table $table): Table
    {
        $table->getColumn('town')?->label('Town');

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes())
            ->headerActions([
                CreateAction::make()
                    ->url(fn (): string => EateryTownResource::getUrl('create', ['county' => $this->getOwnerRecord()->getKey()])),
            ]);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    /** @param EateryCounty $ownerRecord */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->slug !== 'london';
    }
}
