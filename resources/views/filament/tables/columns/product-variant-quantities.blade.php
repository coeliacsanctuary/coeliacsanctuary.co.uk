<div class="flex flex-col px-3 py-4 text-sm leading-6">
    @foreach ($getRecord()->variants as $variant)
        <span class="flex items-center gap-2">
            {{ $variant->quantity }}

            @if ($variant->live && $variant->quantity < 10)
                <x-filament::badge color="warning" size="sm">Low stock</x-filament::badge>
            @endif
        </span>
    @endforeach
</div>
