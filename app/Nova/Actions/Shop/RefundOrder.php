<?php

declare(strict_types=1);

namespace App\Nova\Actions\Shop;

use App\Actions\Shop\RefundOrderAction;
use App\DataObjects\Shop\RefundOrderDto;
use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderItem;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\DestructiveAction;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Currency;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class RefundOrder extends DestructiveAction
{
    /**
     * @var Collection<int, ShopOrder> $models
     */
    public function handle(ActionFields $fields, Collection $models): void
    {
        /** @var ShopOrder $order */
        $order = $models->first();

        $order->loadMissing(['payment', 'customer']);

        $dto = new RefundOrderDto(
            $fields->integer('amount', $order->payment->total),
            $fields->string('note')->toString(),
            $order->state_id >= OrderState::SHIPPED ? false : $fields->boolean('cancel'),
            $fields->boolean('notify'),
            $fields->get('reason') ? $fields->string('reason')->toString() : null,
            $fields->get('created_at') ? $fields->date('created_at') : now(),
        );

        app(RefundOrderAction::class)->handle($order, $dto);
    }

    /**
     * @return array<int, \Laravel\Nova\Fields\Field>
     */
    public function fields(NovaRequest $request): array
    {
        /** @var ShopOrder $order */
        $order = $this->resource;

        if ( ! $order && $request->has('resources')) {
            $order = ShopOrder::query()->find($request->input('resources')[0]);
        }

        if ( ! $order) {
            return [];
        }

        $total = number_format($order->payment->total / 100, 2);
        $subtotal = number_format($order->payment->subtotal / 100, 2);
        $physicalTotal = number_format($order->items?->sum(fn (ShopOrderItem $item): int|float => $item->quantity * $item->product_price) / 100, 2);
        $digitalTotal = number_format($order->digitalItems?->sum(fn (ShopOrderDigitalItem $item) => $item->digital_card_price) / 100, 2);
        $postage = number_format($order->payment->postage / 100, 2);
        $fee = number_format($order->payment->fee / 100, 2);

        $baseFields = [
            Select::make('Amount', 'refund_type')
                ->displayUsingLabels()
                ->options(fn (): array => array_filter([
                    'full' => 'Full Amount',
                    'no_postage' => 'Subtotal excluding postage',
                    $digitalTotal > 0 ? 'physical' : null => 'Physical Items Only',
                    $digitalTotal > 0 ? 'physical_plus_postage' : null => 'Physical Plus Postage',
                    'custom' => 'Custom',
                ]))
                ->default('full')
                ->fullWidth(),
        ];

        if ($digitalTotal) {
            $baseFields[] = Heading::make('Please note, this order contains digital items, access to digital items can not be revoked if you refund the full amount.');
        }

        $baseFields = [
            ...$baseFields,
            Currency::make('', 'amount')
                ->asMinorUnits()
                ->dependsOn(['refund_type'], function (Currency $field, NovaRequest $request, FormData $data) use ($total, $subtotal, $physicalTotal, $postage): Currency {
                    $field->readonly($data->get('refund_type') !== 'custom');

                    $value = match ($data->get('refund_type')) {
                        'full' => $total,
                        'no_postage' => $subtotal,
                        'physical' => $physicalTotal,
                        'physical_plus_postage' => (float) $physicalTotal + (float) $postage,
                        'custom' => 0,
                    };

                    $field->setValue($value);

                    return $field;
                })
                ->default($total)
                ->max($total)
                ->fullWidth()
                ->help("Subtotal: £{$subtotal} / Physical Total: £{$physicalTotal} / Digital Total: £{$digitalTotal} / Postage: £{$postage} / Fee: £{$fee}"),

            Textarea::make('Internal Note', 'note')
                ->rows(2)
                ->fullWidth(),
        ];

        if ( ! $order->payment->response->charge_id) {
            return [
                Heading::make('<p class="text-red-500">This order can not be automatically refunded in Stripe, you can only create a manual log of the refund.</p>')->asHtml(),

                ...$baseFields,

                DateTime::make('Refund Date', 'created_at')
                    ->fullWidth(),
            ];
        }

        return [
            ...$baseFields,

            Boolean::make('Cancel Order', 'cancel')
                ->readonly($order->state_id >= OrderState::SHIPPED)
                ->fullWidth(),

            Boolean::make('Notify Customer', 'notify')
                ->dependsOn(['cancel'], function (Boolean $field, NovaRequest $request, FormData $data): void {
                    if ($data->boolean('cancel')) {
                        $field->setValue(false);
                        $field->help('Customer will be automatically notified when canceling an order');
                    }

                    $field->readonly($data->boolean('cancel'));
                })
                ->fullWidth(),

            Textarea::make('Reason for refund', 'reason')
                ->fullWidth()
                ->help('Included on the email to the customer, optional')
                ->dependsOn(['notify', 'cancel'], function (Textarea $field, NovaRequest $request, FormData $data): void {
                    if ($data->boolean('cancel')) {
                        $field->hide();
                    }

                    if ($data->boolean('notify') === false) {
                        $field->readonly()->setValue(null);
                    }
                }),
        ];
    }
}
