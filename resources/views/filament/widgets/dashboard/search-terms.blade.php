<x-filament-widgets::widget>
    <x-filament::section :heading="$heading" :description="$description">
        @if ($filterable)
            <x-slot name="afterHeader">
                <x-filament::dropdown :menu="false" placement="bottom-end" shift width="xs">
                    <x-slot name="trigger">
                        <x-filament::icon-button icon="heroicon-m-funnel" color="gray" label="Filter" />
                    </x-slot>

                    <div class="p-4">{{ $this->filtersForm }}</div>
                </x-filament::dropdown>
            </x-slot>
        @endif

        @if ($terms->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">No searches in this period.</p>
        @else
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($terms as $term)
                        <tr>
                            <td class="py-1.5 text-gray-950 dark:text-white">{{ $term->term }}</td>
                            <td class="py-1.5 text-right text-gray-500 dark:text-gray-400">
                                {{ number_format($term->searches) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
