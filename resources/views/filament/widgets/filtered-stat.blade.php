<x-filament-widgets::widget class="fi-wi-stats-overview">
    <div class="relative h-full">
        {{ $this->content }}

        <div class="absolute top-4 right-4">
            <x-filament::input.wrapper inline-prefix wire:target="filter">
                <x-filament::input.select inline-prefix wire:model.live="filter">
                    @foreach ($filters as $option => $label)
                        <option value="{{ $option }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </div>
</x-filament-widgets::widget>
