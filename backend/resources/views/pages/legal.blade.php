<x-layouts.guest :title="__('legal.'.$page.'.title')" wide>
    <article class="card space-y-4">
        <h1>{{ __('legal.'.$page.'.title') }}</h1>
        <p class="text-sm text-steel">{{ __('legal.updated') }}</p>
        @foreach (__('legal.'.$page.'.sections') as [$heading, $text])
            <section>
                <h2>{{ $heading }}</h2>
                <p class="mt-1 text-sm leading-7">{{ $text }}</p>
            </section>
        @endforeach
    </article>
</x-layouts.guest>
