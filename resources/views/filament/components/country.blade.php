@props(['country', 'withName'])

<span class="flex items-center gap-2">
    <img
        src="https://flagcdn.com/32x24/{{ strtolower($country->iso_code) }}.png"
        alt="{{ $country->country }}"
        width="32"
        height="24"
    />

    @if ($withName)
        <span>{{ $country->country }}</span>
    @endif
</span>
