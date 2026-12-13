<?php

declare(strict_types=1);

namespace App\Http\Controllers\Filament\Shop\DispatchSlip;

use App\Actions\Shop\GetDispatchSlipOrdersAction;
use App\Actions\Shop\RenderDispatchSlipAction;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ShowController
{
    public function __invoke(
        Request $request,
        GetDispatchSlipOrdersAction $getDispatchSlipOrdersAction,
        RenderDispatchSlipAction $renderDispatchSlipAction,
        string $ids,
    ): Response {
        $resend = $request->boolean('resend');

        $overrides = $resend
            ? collect((array) json_decode($request->string('options')->toString(), true))
                ->mapWithKeys(fn (int|string $quantity, int|string $itemId): array => [(int) $itemId => (int) $quantity])
            : null;

        $pdf = $renderDispatchSlipAction->handle($getDispatchSlipOrdersAction->handle($ids), $resend, $overrides);

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="slips.pdf"',
        ]);
    }
}
