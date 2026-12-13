<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Categories\Pages;

use App\Filament\Resources\Shop\Categories\CategoryResource;
use App\Filament\Resources\Shop\Categories\Pages\EditCategory;
use App\Models\Shop\ShopCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EditCategoryTest extends TestCase
{
    protected ShopCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        $this->actingAs($this->create(User::class));

        $this->category = $this->create(ShopCategory::class, ['title' => 'Stickers', 'slug' => 'stickers']);

        $this->category->addMedia(UploadedFile::fake()->image('header.jpg'))->toMediaCollection('primary');
        $this->category->addMedia(UploadedFile::fake()->image('social.jpg'))->toMediaCollection('social');
    }

    #[Test]
    public function itUpdatesTheCategory(): void
    {
        $this->editPage()
            ->fillForm(['title' => 'Gluten Free Stickers'])
            ->call('save')
            ->assertNotified()
            ->assertHasNoFormErrors();

        $this->assertSame('Gluten Free Stickers', $this->category->refresh()->title);
    }

    #[Test]
    public function theSlugCannotBeChanged(): void
    {
        $this->editPage()->assertSchemaComponentStateSet('slug', 'stickers')->assertFormFieldDisabled('slug');
    }

    #[Test]
    public function itDoesNotShowTheRelationManagers(): void
    {
        $this->assertSame([], $this->editPage()->instance()->getRelationManagers());
    }

    #[Test]
    public function itRedirectsToTheCategoryPage(): void
    {
        $this->editPage()->call('save')->assertRedirect(CategoryResource::getUrl('view', ['record' => $this->category]));
    }

    protected function editPage(): Testable
    {
        return Livewire::test(EditCategory::class, ['record' => $this->category->getRouteKey()]);
    }
}
