<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Pages\NationwideBranchImport;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NationwideBranchImportPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(NationwideBranchImport::getUrl())->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheNationwideBranchImportPage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(NationwideBranchImport::getUrl())
            ->assertOk();
    }
}
