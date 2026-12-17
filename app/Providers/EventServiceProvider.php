<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\ContactFormSubmittedEvent;
use App\Events\Shop\OrderCancelledEvent;
use App\Events\Shop\OrderPaidEvent;
use App\Events\Shop\OrderShippedEvent;
use App\Listeners\RestrictNonProductionMailListener;
use App\Listeners\SendContactFormListener;
use App\Listeners\Shop\SendMyTravelCardsInvitationIfRequired;
use App\Listeners\Shop\SendOrderCancellationNotification;
use App\Listeners\Shop\SendOrderConfirmationMails;
use App\Listeners\Shop\SendOrderShippedNotification;
use App\Listeners\Shop\SendOrderToFinanceService;
use App\Listeners\Shop\SubscribeToNewsletterIfRequired;
use App\Listeners\Shop\SyncProductsToGoogleMerchantOnOrderPaid;
use App\Listeners\Shop\SyncStripeData;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Mail\Events\MessageSending;
use Override;

class EventServiceProvider extends ServiceProvider
{
    #[Override]
    protected $listen = [
        OrderPaidEvent::class => [
            SendOrderConfirmationMails::class,
            SendMyTravelCardsInvitationIfRequired::class,
            SubscribeToNewsletterIfRequired::class,
            SyncProductsToGoogleMerchantOnOrderPaid::class,
            SendOrderToFinanceService::class,
            SyncStripeData::class,
        ],
        OrderShippedEvent::class => [SendOrderShippedNotification::class],
        OrderCancelledEvent::class => [SendOrderCancellationNotification::class],
        ContactFormSubmittedEvent::class => [SendContactFormListener::class],
        MessageSending::class => [RestrictNonProductionMailListener::class],
    ];
}
