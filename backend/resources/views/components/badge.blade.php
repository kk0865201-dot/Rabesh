@props(['status'])
@php
    // Tinted background with dark text; the word is always shown (design system).
    $tone = match ($status->value) {
        'pending' => 'bg-slate-100 text-slate-700',
        'accepted' => 'bg-blue-100 text-blue-800',
        'prepared' => 'bg-violet-100 text-violet-800',
        'out_for_delivery', 'assigned', 'withdrawn' => 'bg-amber-100 text-amber-800',
        'delivered', 'active', 'published' => 'bg-green-100 text-green-800',
        'returned', 'failed_attempt' => 'bg-pink-100 text-pink-800',
        default => 'bg-red-100 text-red-800',
    };
@endphp
<span class="badge {{ $tone }}">{{ $status->label() }}</span>
