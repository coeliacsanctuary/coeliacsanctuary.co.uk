@php($state = $order->state_id)

<div class="flex flex-col gap-y-6 py-2">
    @if ($state === \App\Enums\Shop\OrderState::CANCELLED)
        <span class="font-semibold text-red-500">Order Cancelled</span>
    @else
        @if ($state === \App\Enums\Shop\OrderState::PAID)
            <span>No, order not printed yet</span>
        @elseif ($state === \App\Enums\Shop\OrderState::READY)
            <x-filament::button
                color="success"
                size="sm"
                :style="'width: ' . $width"
                x-on:click.stop="{{ $shipAction }}"
            >
                Mark As Shipped
            </x-filament::button>
        @endif

        @if ($state === \App\Enums\Shop\OrderState::SHIPPED)
            <span>Yes, {{ $order->shipped_at?->format('jS M y') }}</span>
        @else
            <x-filament::button
                color="danger"
                size="sm"
                :style="'width: ' . $width"
                x-on:click.stop="{{ $cancelAction }}"
            >
                Cancel and Refund Order
            </x-filament::button>
        @endif
    @endif
</div>
