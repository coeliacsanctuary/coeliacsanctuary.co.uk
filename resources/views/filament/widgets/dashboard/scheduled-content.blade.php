<x-filament-widgets::widget>
    <x-filament::section heading="Scheduled" icon="heroicon-o-clock" icon-color="warning" compact>
        <ul class="flex flex-col gap-2 text-sm">
            @foreach ($items as $item)
                <li class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="gray">{{ $item['type'] }}</x-filament::badge>

                    <a
                        href="{{ $item['url'] }}"
                        class="font-medium text-gray-950 hover:underline dark:text-white"
                    >{{ $item['title'] }}</a>

                    <span class="text-gray-500 dark:text-gray-400">goes live {{ $item['publishAt'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
