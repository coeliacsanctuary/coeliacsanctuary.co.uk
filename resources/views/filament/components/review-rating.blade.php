@php($rating = (int) $rating)

<span
    @class([
        'text-green-700' => $rating === 5,
        'text-yellow-500' => $rating === 4,
        'text-blue-700' => $rating === 3,
        'text-gray-800' => $rating === 2,
        'text-red-700' => $rating < 2,
    ])
>{{ $rating }} stars</span>
