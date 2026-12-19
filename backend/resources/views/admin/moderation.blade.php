<x-layouts.panel :title="__('panel.nav.moderation')">
    <nav class="mb-4 flex gap-1">
        @foreach (['listings', 'reviews'] as $name)
            <a class="tab {{ $tab === $name ? 'tab-active' : '' }}" href="{{ route('admin.moderation', ['tab' => $name]) }}">{{ __('panel.moderation.'.$name) }}</a>
        @endforeach
    </nav>
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input name="q" value="{{ request('q') }}" class="input !w-64" placeholder="{{ __('panel.common.search') }}" aria-label="{{ __('panel.common.search') }}">
        @if ($tab === 'listings')
            <select name="status" class="input !w-40" aria-label="{{ __('panel.common.status') }}">
                <option value="">{{ __('panel.common.all') }}</option>
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}" @selected(request('status') === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
        @endif
        <button class="btn btn-secondary">{{ __('panel.common.filter') }}</button>
    </form>

    @if ($items->isEmpty())
        <x-empty icon="rule">{{ __('panel.common.none') }}</x-empty>
    @elseif ($tab === 'listings')
        <div class="card overflow-x-auto !p-0">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('panel.inventory.part') }}</th>
                        <th>{{ __('panel.moderation.merchant') }}</th>
                        <th>{{ __('panel.inventory.price') }}</th>
                        <th>{{ __('panel.common.status') }}</th>
                        <th>{{ __('panel.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $part)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($photo = $part->photos->first())
                                        <a href="{{ asset('storage/'.$photo->file_path) }}" target="_blank" class="shrink-0"><img src="{{ asset('storage/'.$photo->file_path) }}" alt="" class="size-12 rounded-lg object-cover"></a>
                                    @endif
                                    <div>
                                        <p class="font-semibold">{{ $part->name }}</p>
                                        <p class="text-xs text-steel">{{ $part->category->translatedName() }} · {{ $part->condition_grade->label() }}</p>
                                        <p class="max-w-xs text-xs text-steel">{{ Str::limit($part->description, 80) }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $part->merchant->store_name }}</td>
                            <td><x-money :value="$part->price" /></td>
                            <td><x-badge :status="$part->status" /></td>
                            <td>
                                @if ($part->status === App\Enums\PartStatus::Published)
                                    <x-confirm :action="route('admin.listings.suspend', $part)" :label="__('panel.users.suspend')" :title="__('panel.moderation.suspend_title')" variant="danger" reason>
                                        <p class="mb-3">{{ $part->name }}</p>
                                    </x-confirm>
                                @elseif ($part->status === App\Enums\PartStatus::Suspended)
                                    <x-confirm :action="route('admin.listings.reinstate', $part)" :label="__('panel.users.reinstate')">
                                        <p>{{ $part->name }}</p>
                                    </x-confirm>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card overflow-x-auto !p-0">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('panel.moderation.merchant') }}</th>
                        <th>{{ __('panel.moderation.rating') }}</th>
                        <th>{{ __('panel.moderation.comment') }}</th>
                        <th>{{ __('panel.common.status') }}</th>
                        <th>{{ __('panel.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $review)
                        <tr>
                            <td>{{ $review->order->merchant->store_name }}<p class="text-xs text-steel"><x-time :value="$review->created_at" /></p></td>
                            <td><span dir="ltr">{{ $review->rating }} / 5</span></td>
                            <td dir="auto" class="max-w-xs">{{ $review->comment }}</td>
                            <td><span class="badge {{ $review->is_hidden ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">{{ __('panel.moderation.'.($review->is_hidden ? 'hidden' : 'visible')) }}</span></td>
                            <td>
                                @unless ($review->is_hidden)
                                    <x-confirm :action="route('admin.reviews.hide', $review)" :label="__('panel.moderation.hide')" :title="__('panel.moderation.hide_title')" variant="danger" reason />
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    {{ $items->links('components.pagination') }}
</x-layouts.panel>
