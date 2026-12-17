@props([
    'searches' => [],
])

<div class="space-y-2">
    <p class="text-xs font-medium tracking-wide text-gray-400 uppercase dark:text-gray-500">Most Recent Searches</p>

    <ol class="divide-y divide-gray-200 rounded-lg border border-gray-200 dark:divide-white/10 dark:border-white/10">
        @forelse ($searches as $searchedAt)
            <li class="px-4 py-2 text-sm text-gray-950 dark:text-white">{{ $searchedAt }}</li>
        @empty
            <li class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">This term has no recorded searches.</li>
        @endforelse
    </ol>
</div>
