<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Recipes\Pages;

use App\Filament\Resources\MainSite\Recipes\RecipeResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateRecipe extends CreateRecord
{
    #[Override]
    protected static string $resource = RecipeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return RecipeResource::mutateForSave($data);
    }
}
