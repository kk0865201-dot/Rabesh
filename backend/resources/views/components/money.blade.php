@props(['value'])
<span {{ $attributes->class('whitespace-nowrap') }}><span dir="ltr">{{ number_format($value / 1000, 3) }}</span> {{ __('panel.common.lyd') }}</span>
