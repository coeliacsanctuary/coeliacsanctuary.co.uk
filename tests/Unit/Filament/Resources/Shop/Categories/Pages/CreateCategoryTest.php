<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Categories\Pages;

use App\Filament\Resources\Shop\Categories\CategoryResource;
use App\Filament\Resources\Shop\Categories\Pages\CreateCategory;
use App\Models\Shop\ShopCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateCategoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Storage::fake('media');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itCreatesTheCategory(): void
    {
        $this->fillCategory()->call('create')->assertHasNoFormErrors();

        $category = $this->createdCategory();

        $this->assertSame('Gluten Free Stickers', $category->title);
        $this->assertSame('gluten-free-stickers', $category->slug);
        $this->assertSame('Stickers for your lunchbox.', $category->description);
        $this->assertSame('stickers,gluten free', $category->meta_keywords);
        $this->assertSame('Buy gluten free stickers.', $category->meta_description);
    }

    #[Test]
    public function itStoresTheImages(): void
    {
        $this->fillCategory()->call('create')->assertHasNoFormErrors();

        $category = $this->createdCategory();

        $this->assertCount(1, $category->getMedia('primary'));
        $this->assertCount(1, $category->getMedia('social'));
    }

    #[Test]
    public function itRequiresTheFields(): void
    {
        $this->fillCategory([
            'title' => '',
            'slug' => '',
            'description' => '',
            'meta_keywords' => '',
            'meta_description' => '',
            'header' => [],
            'social' => [],
        ])
            ->call('create')
            ->assertHasFormErrors([
                'title' => 'required',
                'slug' => 'required',
                'description' => 'required',
                'meta_keywords' => 'required',
                'meta_description' => 'required',
                'header' => 'required',
                'social' => 'required',
            ]);
    }

    #[Test]
    public function itRejectsASlugAnotherCategoryAlreadyUses(): void
    {
        $this->create(ShopCategory::class, ['slug' => 'gluten-free-stickers']);

        $this->fillCategory()
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
    }

    #[Test]
    public function itRedirectsToTheCategoryPage(): void
    {
        $this->fillCategory()
            ->call('create')
            ->assertRedirect(CategoryResource::getUrl('view', ['record' => $this->createdCategory()]));
    }

    protected function fillCategory(array $overrides = []): Testable
    {
        return Livewire::test(CreateCategory::class)
            ->fillForm([
                'title' => 'Gluten Free Stickers',
                'slug' => 'gluten-free-stickers',
                'description' => 'Stickers for your lunchbox.',
                'meta_keywords' => 'stickers,gluten free',
                'meta_description' => 'Buy gluten free stickers.',
                'header' => [UploadedFile::fake()->image('header.jpg')],
                'social' => [UploadedFile::fake()->image('social.jpg')],
                ...$overrides,
            ]);
    }

    protected function createdCategory(): ShopCategory
    {
        return ShopCategory::query()->withoutGlobalScopes()->firstOrFail();
    }
}
