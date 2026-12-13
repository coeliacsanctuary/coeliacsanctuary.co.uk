<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use App\Models\Shop\ShopOrderReview;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderReviewPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->create(ShopOrderReview::class);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(OrderReviewResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheOrderReviewList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(OrderReviewResource::getUrl('index'))
            ->assertOk();
    }
}
