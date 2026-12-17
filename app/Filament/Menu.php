<?php

declare(strict_types=1);

namespace App\Filament;

use App\Filament\Pages\DailyStock;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\NationwideBranchImport;
use App\Filament\Pages\RefreshAdsTxt;
use App\Filament\Resources\AskSealiac\AskSealiacChats\AskSealiacChatResource;
use App\Filament\Resources\EatingOut\Eateries\EateryResource;
use App\Filament\Resources\EatingOut\EateryAiDescriptions\EateryAiDescriptionResource;
use App\Filament\Resources\EatingOut\EateryAlerts\EateryAlertResource;
use App\Filament\Resources\EatingOut\EateryAreas\EateryAreaResource;
use App\Filament\Resources\EatingOut\EateryBoroughs\EateryBoroughResource;
use App\Filament\Resources\EatingOut\EateryCounties\EateryCountyResource;
use App\Filament\Resources\EatingOut\EateryCuisines\EateryCuisineResource;
use App\Filament\Resources\EatingOut\EateryMagicRoutes\EateryMagicRouteResource;
use App\Filament\Resources\EatingOut\EateryRecommendations\EateryRecommendationResource;
use App\Filament\Resources\EatingOut\EateryReports\EateryReportResource;
use App\Filament\Resources\EatingOut\EateryReviews\EateryReviewResource;
use App\Filament\Resources\EatingOut\EaterySearches\EaterySearchResource;
use App\Filament\Resources\EatingOut\EaterySuggestedEdits\EaterySuggestedEditResource;
use App\Filament\Resources\EatingOut\EateryTowns\EateryTownResource;
use App\Filament\Resources\EatingOut\EateryTrips\EateryTripResource;
use App\Filament\Resources\MainSite\Announcements\AnnouncementResource;
use App\Filament\Resources\MainSite\Blogs\BlogResource;
use App\Filament\Resources\MainSite\Collections\CollectionResource;
use App\Filament\Resources\MainSite\Comments\CommentResource;
use App\Filament\Resources\MainSite\Popups\PopupResource;
use App\Filament\Resources\MainSite\Recipes\RecipeResource;
use App\Filament\Resources\MainSite\Redirects\RedirectResource;
use App\Filament\Resources\MainSite\SealiacOverviews\SealiacOverviewResource;
use App\Filament\Resources\Search\Searches\SearchResource;
use App\Filament\Resources\Shop\Baskets\BasketResource;
use App\Filament\Resources\Shop\Categories\CategoryResource;
use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Filament\Resources\Shop\DigitalCardTypes\DigitalCardTypeResource;
use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Filament\Resources\Shop\Holidays\HolidayResource;
use App\Filament\Resources\Shop\MassDiscounts\MassDiscountResource;
use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\OrderSources\OrderSourceResource;
use App\Filament\Resources\Shop\PostagePrices\PostagePriceResource;
use App\Filament\Resources\Shop\TravelCardSearchHistories\TravelCardSearchHistoryResource;
use App\Filament\Resources\Shop\Products\ProductResource;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;

class Menu
{
    public static function make(NavigationBuilder $builder): NavigationBuilder
    {
        return $builder
            ->items([
                ...Dashboard::getNavigationItems(),
                NavigationItem::make('Mailcoach')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->url(config('mail.mailers.mailcoach.url'), shouldOpenInNewTab: true),
            ])
            ->groups([
                ...self::section('Main Site', [
                    NavigationGroup::make()
                        ->items([
                            ...BlogResource::getNavigationItems(),
                            ...RecipeResource::getNavigationItems(),
                            ...CollectionResource::getNavigationItems(),
                            ...CommentResource::getNavigationItems(),
                            ...PopupResource::getNavigationItems(),
                            ...AnnouncementResource::getNavigationItems(),
                            ...RedirectResource::getNavigationItems(),
                            ...SealiacOverviewResource::getNavigationItems(),
                        ]),
                ]),

                ...self::section('Tools', [
                    NavigationGroup::make()
                        ->items([
                            ...RefreshAdsTxt::getNavigationItems(),
                        ]),
                ]),

                ...self::section('Ask Sealiac Chat', [
                    NavigationGroup::make()
                        ->items([
                            ...AskSealiacChatResource::getNavigationItems(),
                        ]),
                ]),

                ...self::section('Eating Out', [
                    NavigationGroup::make('Locations')
                        ->items([
                            ...EateryResource::getNavigationItems(),
                            ...EateryCountyResource::getNavigationItems(),
                            ...EateryTownResource::getNavigationItems(),
                            ...EateryBoroughResource::getNavigationItems(),
                            ...EateryAreaResource::getNavigationItems(),
                            ...EateryCuisineResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Magic Routes')
                        ->items([
                            ...EateryMagicRouteResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Feedback')
                        ->items([
                            ...EateryReviewResource::getNavigationItems(),
                            ...EateryAlertResource::getNavigationItems(),
                            ...EateryReportResource::getNavigationItems(),
                            ...EaterySuggestedEditResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Recommendations')
                        ->items([
                            ...EateryRecommendationResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Search')
                        ->items([
                            ...EaterySearchResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Trip Planner')
                        ->items([
                            ...EateryTripResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Misc')
                        ->items([
                            ...EateryAiDescriptionResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Imports')
                        ->items([
                            ...NationwideBranchImport::getNavigationItems(),
                        ]),
                ]),

                ...self::section('Search', [
                    NavigationGroup::make()
                        ->items([
                            ...SearchResource::getNavigationItems(),
                        ]),
                ]),

                ...self::section('Shop', [
                    NavigationGroup::make('Sales')
                        ->items([
                            ...BasketResource::getNavigationItems(),
                            ...OrderResource::getNavigationItems(),
                            ...DigitalOrderResource::getNavigationItems(),
                            ...DailyStock::getNavigationItems(),
                            ...OrderReviewResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Physical Inventory')
                        ->items([
                            ...CategoryResource::getNavigationItems(),
                            ...ProductResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Digital Products')
                        ->items([
                            ...DigitalCardResource::getNavigationItems(),
                            ...DigitalCardTypeResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Admin')
                        ->items([
                            ...DiscountCodeResource::getNavigationItems(),
                            ...PostagePriceResource::getNavigationItems(),
                            ...MassDiscountResource::getNavigationItems(),
                            ...HolidayResource::getNavigationItems(),
                            ...OrderSourceResource::getNavigationItems(),
                        ]),

                    NavigationGroup::make('Search')
                        ->items([
                            ...TravelCardSearchHistoryResource::getNavigationItems(),
                        ]),
                ]),
            ]);
    }

    /**
     * @param  array<NavigationGroup>  $groups
     * @return array<NavigationGroup>
     */
    protected static function section(string $label, array $groups): array
    {
        $groups[0]->extraSidebarAttributes(['data-section' => $label]);

        return $groups;
    }
}
