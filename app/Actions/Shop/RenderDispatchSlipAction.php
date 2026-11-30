<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Models\Shop\ShopOrder;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class RenderDispatchSlipAction
{
    public function __construct(protected Dompdf $pdf)
    {
        //
    }

    /**
     * @param  Collection<int, ShopOrder>  $orders
     * @param  SupportCollection<int, int>|null  $overrides
     */
    public function handle(Collection $orders, bool $resend = false, ?SupportCollection $overrides = null): string
    {
        $this->pdf
            ->setOptions(new Options(['isRemoteEnabled' => true]))
            ->setHttpContext(stream_context_create([
                'ssl' => [
                    'allow_self_signed' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]))
            ->loadHtml(view('nova.shop-dispatch-slip', [
                'orders' => $orders,
                'resend' => $resend,
                'overrides' => $overrides ?? [],
            ])->render());

        $this->pdf->setPaper('A4');

        $this->pdf->render();

        return (string) $this->pdf->output();
    }
}
