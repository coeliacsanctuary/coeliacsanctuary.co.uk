@php($items = $getRecord()->products)

<div class="flex flex-col px-3 py-2">
    @foreach ($items as $item)
        <span class="font-bold">{{ $item->product?->title }}</span>

        @php($rating = (int) $item->rating)

        <span
            @class([
                'text-green-700' => $rating === 5,
                'text-yellow-500' => $rating === 4,
                'text-blue-700' => $rating === 3,
                'text-gray-800' => $rating === 2,
                'text-red-700' => $rating < 2,
            ])
        >{{ $item->rating }} stars</span>

        <span @class(['inline-block border-b border-gray-300 pb-2 mb-2' => ! $loop->last])>
            {{ \Illuminate\Support\Str::limit($item->review, 150) }}
        </span>
    @endforeach
</div>
