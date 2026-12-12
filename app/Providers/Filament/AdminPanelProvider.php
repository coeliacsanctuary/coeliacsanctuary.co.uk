<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use App\Filament\Menu;
use App\Filament\Support\EditRecordPageClassGenerator;
use App\Http\Controllers\Filament\Shop\DispatchSlip\ShowController as DispatchSlipShowController;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Commands\FileGenerators\Resources\Pages\ResourceEditRecordPageClassGenerator;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Foundation\Vite;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentColor;
use Filament\Tables\Table;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('cs-adm-new')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(
                PanelsRenderHook::SCRIPTS_BEFORE,
                fn (): string => '<script src="' . app(Vite::class)->asset('resources/js/filament/body-field.js') . '"></script>',
            )
            ->font('Raleway')
            ->login()
            ->profile()
            ->multiFactorAuthentication([
                AppAuthentication::make(),
            ], isRequired: app()->isProduction())
            ->brandLogo('/images/logo.svg')
            ->brandLogoHeight('2.5rem')
            ->colors([
                'primary' => '#80CCFC',
            ])
            ->maxContentWidth(Width::Full)
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigation(Menu::make(...))
            ->collapsibleNavigationGroups(false)
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('shop/dispatch-slip/pdf/{ids}', DispatchSlipShowController::class)->name('shop.dispatch-slip.pdf');
            });
    }

    public function boot(): void
    {
        $this->app->bind(ResourceEditRecordPageClassGenerator::class, EditRecordPageClassGenerator::class);

        FilamentColor::register([
            'primary' => '#80CCFC',
            'info' => '#DBBC25',
        ]);

        Table::configureUsing(function (Table $table): void {
            $table
                ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes())
                ->defaultPaginationPageOption(25);
        });

        SpatieMediaLibraryFileUpload::configureUsing(function (SpatieMediaLibraryFileUpload $component): void {
            $component->disk('media')->preserveFilenames();
        });

        if (Str::startsWith(Request::path(), 'admin')) {
            Model::automaticallyEagerLoadRelationships();
            Model::setAllGlobalScopes([]);
        }
    }
}
