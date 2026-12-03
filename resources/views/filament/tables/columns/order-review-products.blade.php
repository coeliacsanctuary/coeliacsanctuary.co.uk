@php($items = $getRecord()->products)

<div class="flex flex-col px-3 py-2">
    @foreach ($items as $item)
        <span class="font-bold">{{ $item->product?->title }}</span>

        @include('filament.components.review-rating', ['rating' => $item->rating])

        <span @class(['inline-block border-b border-gray-300 pb-2 mb-2' => ! $loop->last])> {{ $item->review }} </span>
    @endforeach
</div>
