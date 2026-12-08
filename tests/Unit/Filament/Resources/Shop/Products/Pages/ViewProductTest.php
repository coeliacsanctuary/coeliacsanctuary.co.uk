<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\Pages\ViewProduct;
use App\Filament\Resources\Shop\Products\Widgets\ProductSalesChart;
use App\Filament\Resources\Shop\Products\Widgets\ProductSalesStats;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Database\Seeders\ShopScaffoldingSeeder;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class ViewProductTest extends TestCase
{
    protected ShopProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->seed(ShopScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));

        $this->product = $this->create(ShopProduct::class, [
            'title' => 'Spanish Coeliac Travel Card',
            'description' => 'A handy travel card.',
        ]);

        $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->notLive()->create();
    }

    #[Test]
    public function itShowsTheProductEvenWhenItHasNoLiveVariants(): void
    {
        $this->viewProduct()
            ->assertOk()
            ->assertSee('Spanish Coeliac Travel Card')
            ->assertSee('A handy travel card.');
    }

    #[Test]
    public function itRendersTheDescriptionsAsHtml(): void
    {
        $this->product->update([
            'description' => '<p>A <strong>handy</strong> card.</p>',
            'long_description' => '<p>Use it <em>abroad</em>.</p>',
        ]);

        $this->viewProduct()
            ->assertSeeHtml('<strong>handy</strong>')
            ->assertSeeHtml('<em>abroad</em>');
    }

    #[Test]
    public function itHasAnEditAction(): void
    {
        $this->viewProduct()->assertActionExists('edit');
    }

    #[Test]
    public function itShowsTheSalesStatsAndChart(): void
    {
        $widgets = new ReflectionMethod(ViewProduct::class, 'getHeaderWidgets')->invoke($this->viewProduct()->instance());

        $this->assertSame([ProductSalesStats::class, ProductSalesChart::class], $widgets);
    }

    protected function viewProduct(): Testable
    {
        return Livewire::test(ViewProduct::class, ['record' => $this->product->getRouteKey()]);
    }
}
