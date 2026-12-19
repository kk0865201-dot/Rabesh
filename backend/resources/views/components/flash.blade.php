@if (session('status'))
    <p role="status" class="mb-4 rounded-lg bg-green-100 px-4 py-3 text-sm font-medium text-green-800">{{ session('status') }}</p>
@endif
@if (session('error') || $errors->any())
    <div role="alert" class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm font-medium text-red-800">
        <p>{{ session('error') ?: __('errors.VALIDATION_FAILED') }}</p>
        @if ($errors->any())
            <ul class="mt-1 list-inside list-disc font-normal">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
