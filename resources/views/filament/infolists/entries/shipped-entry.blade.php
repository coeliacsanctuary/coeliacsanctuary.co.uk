<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    @include('filament.components.order-shipped', [
        'order' => $getRecord(),
        'width' => '160px',
        'shipAction' => "\$wire.mountAction('shipOrder')",
        'cancelAction' => "\$wire.mountAction('refundOrder', { cancel: true })",
    ])
</x-dynamic-component>
