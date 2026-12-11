<x-filament-widgets::widget>
    <x-filament::section heading="Low Stock" :compact="$variants->isEmpty()">
        @if ($variants->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Stock is fine, nothing will run out in the next 4 weeks.
            </p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 dark:text-gray-400">
                        <th class="pb-2 font-medium">Product</th>
                        <th class="pb-2 text-right font-medium">In stock</th>
                        <th class="pb-2 text-right font-medium">Per week</th>
                        <th class="pb-2 text-right font-medium">Weeks left</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($variants as $variant)
                        <tr>
                            <td class="py-2">
                                <a
                                    href="{{ $variant['url'] }}"
                                    class="font-medium text-gray-950 hover:underline dark:text-white"
                                >{{ $variant['title'] }}</a>
                            </td>
                            <td class="py-2 text-right">{{ $variant['quantity'] }}</td>
                            <td class="py-2 text-right">{{ $variant['perWeek'] }}</td>
                            <td class="py-2">
                                <div class="flex justify-end">
                                    <x-filament::badge :color="$variant['colour']">{{ $variant['weeksLeft'] }}</x-filament::badge>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
