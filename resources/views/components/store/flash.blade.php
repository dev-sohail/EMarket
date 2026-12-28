@php
    $flashes = array_filter([
        'success' => session('success'),
        'error' => session('error'),
    ]);

    $errorBag = $errors ?? new Illuminate\Support\ViewErrorBag;
@endphp

<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    @foreach ($flashes as $level => $message)
        if (typeof showToast === 'function') {
            showToast(@json($message), '{{ $level === 'error' ? 'error' : 'success' }}');
        }
    @endforeach
});
</script>

@if ($errorBag->any())
    <div role="alert" aria-live="assertive" class="mb-4 p-4 rounded-lg border bg-[var(--color-red)]/10 border-[var(--color-red)]/30 text-[var(--color-red)]">
        <div class="flex items-start gap-2">
            <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
            <div class="flex-1">
                <p class="font-medium">
                    {{ trans_choice('There is :count problem with this form.|There are :count problems with this form.', $errorBag->count(), ['count' => $errorBag->count()]) }}
                </p>
                <ul class="list-disc list-inside mt-1 text-sm">
                    @foreach ($errorBag->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
