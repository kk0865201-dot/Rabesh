@props(['value'])
<span dir="ltr" {{ $attributes->class('whitespace-nowrap') }}>{{ App\Support\LocalTime::of($value)->format('Y-m-d H:i') }}</span>
