@php $other = app()->getLocale() === 'ar' ? 'en' : 'ar'; @endphp
<form method="POST" action="{{ route('language', $other) }}" {{ $attributes }}>
    @csrf
    {{-- Each language is written in its own script. --}}
    <button lang="{{ $other }}" class="min-h-12 cursor-pointer rounded-lg border border-current/30 px-4 text-sm font-semibold">
        {{ $other === 'ar' ? 'العربية' : 'English' }}
    </button>
</form>
