<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\ScheduledContentWidget;
use App\Models\Blogs\Blog;
use App\Models\Collections\Collection;
use App\Models\Recipes\Recipe;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScheduledContentWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itIsHiddenWhenNothingIsScheduled(): void
    {
        $this->create(Blog::class);
        $this->build(Recipe::class)->notLive()->create(['publish_at' => null]);
        $this->build(Blog::class)->notLive()->create(['publish_at' => now()->subYears(10)]);

        $this->assertFalse(ScheduledContentWidget::canView());
    }

    #[Test]
    public function itListsScheduledBlogsRecipesAndCollectionsInGoLiveOrder(): void
    {
        $this->build(Blog::class)->notLive()->create(['title' => 'Scheduled Blog', 'publish_at' => now()->addDays(3)]);
        $this->build(Recipe::class)->notLive()->create(['title' => 'Scheduled Recipe', 'publish_at' => now()->addDay()]);
        $this->create(Collection::class, ['title' => 'Scheduled Collection', 'live' => false, 'publish_at' => now()->addDays(2)]);
        $this->create(Blog::class, ['title' => 'Live Blog']);

        $this->assertTrue(ScheduledContentWidget::canView());

        Livewire::test(ScheduledContentWidget::class)
            ->assertSeeInOrder(['Scheduled Recipe', 'Scheduled Collection', 'Scheduled Blog'])
            ->assertDontSee('Live Blog');
    }
}
