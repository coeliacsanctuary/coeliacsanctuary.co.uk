<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\Categories\CategoryResource;
use App\Models\Shop\ShopCategory;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CategoryPanelAccessTest extends TestCase
{
    protected ShopCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->category = $this->create(ShopCategory::class);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(CategoryResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheCategoryList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(CategoryResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenTheCategoryPage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(CategoryResource::getUrl('view', ['record' => $this->category]))
            ->assertOk();
    }
}
