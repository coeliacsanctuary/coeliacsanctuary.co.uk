@php($context = \Illuminate\Support\Js::from(['table' => true, 'recordKey' => (string) $getRecord()->getKey()]))

<div class="px-3">
    @include('filament.components.order-shipped', [
        'order' => $getRecord(),
        'width' => '150px',
        'shipAction' => "\$wire.mountAction('shipOrder', {}, {$context})",
        'cancelAction' => "\$wire.mountAction('refundOrder', { cancel: true }, {$context})",
    ])
</div>
