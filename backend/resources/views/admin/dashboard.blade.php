<x-layouts.panel :title="__('panel.nav.dashboard')">
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ($cards as $key => [$value, $href])
            <x-kpi :label="__('panel.dashboard.'.$key)" :value="$value" :href="$href" />
        @endforeach
    </div>
    <section class="card mt-6">
        <h2>{{ __('panel.dashboard.by_status') }}</h2>
        <div class="mt-4 h-72"><canvas data-chart='@json($chart)'></canvas></div>
    </section>
</x-layouts.panel>
