{{--
    Flash and validation messages for the back office.

    Rendered as inline HTML alerts (role="alert") so messages are visible in
    the page markup. The three message sources (session('success'),
    session('error'), $errors validation bag) are rendered independently — none
    gates on another. A showToast() call is intentionally omitted here so the
    same message text is not duplicated between the inline alert and the toast.
--}}
@php
    $flashes = array_filter([
        'success' => session('success'),
        'error' => session('error'),
    ]);

    $errorBag = $errors ?? new Illuminate\Support\ViewErrorBag;
@endphp

@foreach ($flashes as $level => $message)
    @php
        $alertClass = $level === 'success'
            ? 'bg-[var(--color-sale)]/10 text-[var(--color-sale)] border-[var(--color-sale)]/20'
            : 'bg-[var(--color-red)]/10 text-[var(--color-red)] border-[var(--color-red)]/20';
    @endphp
    <div role="alert" class="p-4 rounded-lg border hairline mb-4 {{ $alertClass }}">
        {{ $message }}
    </div>
@endforeach

@if ($errorBag->any())
    <div role="alert" class="p-4 rounded-lg border hairline mb-4 bg-[var(--color-red)]/10 text-[var(--color-red)] border-[var(--color-red)]/20">
        <p class="font-medium">{{ trans_choice('There is :count problem with this form.|There are :count problems with this form.', $errorBag->count(), ['count' => $errorBag->count()]) }}</p>
        <p class="mt-1 text-sm">Fix the fields marked below.</p>
    </div>
@endif