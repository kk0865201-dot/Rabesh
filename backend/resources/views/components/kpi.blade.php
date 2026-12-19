@props(['label', 'value', 'href' => null])
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif class="card block {{ $href ? 'hover:border-asphalt' : '' }}">
    <p class="text-sm text-steel">{{ $label }}</p>
    <p class="mt-1 text-3xl font-bold" dir="ltr">{{ $value }}</p>
</{{ $href ? 'a' : 'div' }}>
