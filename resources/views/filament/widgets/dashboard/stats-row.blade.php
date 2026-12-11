<x-filament-widgets::widget class="fi-wi-stats-overview">
    <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $heading }}</h2>

            <x-filament::input.wrapper inline-prefix wire:target="filter" class="w-auto">
                <x-filament::input.select inline-prefix wire:model.live="filter">
                    @foreach ($filters as $option => $label)
                        <option value="{{ $option }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        {{ $this->content }}
    </div>
</x-filament-widgets::widget>
