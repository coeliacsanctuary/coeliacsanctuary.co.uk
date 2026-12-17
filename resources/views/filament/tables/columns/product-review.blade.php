<div class="flex flex-col px-3 py-2">
    @include('filament.components.review-rating', ['rating' => $getRecord()->rating])

    <span>{{ $getRecord()->review }}</span>
</div>
