<?php

declare(strict_types=1);

namespace App\Jobs\Shop;

use Illuminate\Foundation\Queue\Queueable;
use App\Models\Shop\ShopOrder;
use App\Notifications\Shop\ReviewOrderInvitationNotification;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendReviewInvitationJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public function __construct(protected ShopOrder $order, protected string $delayText)
    {
    }

    public function uniqueId(): int
    {
        return $this->order->id;
    }

    public function handle(): void
    {
        $invitation = $this->order->reviewInvitation()->firstOrCreate();

        if ($invitation->sent) {
            return;
        }

        $this->order->customer?->notify(new ReviewOrderInvitationNotification($this->order, $this->delayText));

        $invitation->update([
            'sent' => true,
            'sent_at' => Carbon::now(),
        ]);
    }
}
