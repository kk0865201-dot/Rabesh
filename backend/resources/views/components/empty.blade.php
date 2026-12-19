@props(['icon' => 'inbox'])
<div class="card flex flex-col items-center gap-3 py-10 text-center text-steel">
    <span class="material-symbols-outlined !text-4xl" aria-hidden="true">{{ $icon }}</span>
    <p>{{ $slot }}</p>
</div>
