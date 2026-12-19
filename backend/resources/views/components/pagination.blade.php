@if ($paginator->hasPages())
    <nav class="mt-4 flex items-center justify-between gap-3 text-sm">
        @if ($paginator->onFirstPage())
            <span></span>
        @else
            <a class="btn btn-secondary" href="{{ $paginator->previousPageUrl() }}">{{ __('panel.common.back') }}</a>
        @endif
        <span dir="ltr" class="text-steel">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-secondary" href="{{ $paginator->nextPageUrl() }}">{{ __('panel.common.next') }}</a>
        @else
            <span></span>
        @endif
    </nav>
@endif
