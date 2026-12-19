@extends('layouts.admin')
@section('title', 'Regional Settings')
@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Regional Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Time zone, contact details and store location.</p>
    </div>
</div>
@endsection
@section('content')
<div class="flex gap-6">
    @include('admin.setting._nav')

    <form method="POST" action="{{ route('admin.settings.regional.update') }}" class="flex-1 min-w-0 space-y-6">
        @csrf @method('PUT')

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="regional">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-globe mr-2 text-[var(--color-red)]"></i> Regional Settings</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Time zone used across the storefront and admin.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Timezone</label>
                    <select name="timezone" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                        @foreach(\DateTimeZone::listIdentifiers() as $tz)
                            <option value="{{ $tz }}" {{ old('timezone', $settings['timezone'] ?? '') === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Used for banner scheduling, orders, and dates.</p>
                </div>
            </div>
        </div>

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="contact">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-location-dot mr-2 text-[var(--color-red)]"></i> Contact &amp; Location</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">How customers reach you.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Email</label>
                    <input type="email" name="store_email" value="{{ old('store_email', $settings['store_email'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_email') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Phone</label>
                    <input type="text" name="store_phone" value="{{ old('store_phone', $settings['store_phone'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_phone') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">WhatsApp</label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp', $settings['whatsapp'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('whatsapp') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Business Hours</label>
                    <input type="text" name="business_hours" value="{{ old('business_hours', $settings['business_hours'] ?? '') }}" placeholder="Mon - Sat: 9am - 6pm" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('business_hours') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Address</label>
                    <textarea name="store_address" rows="2" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">{{ old('store_address', $settings['store_address'] ?? '') }}</textarea>
                    @error('store_address') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">City</label>
                    <input type="text" name="city" value="{{ old('city', $settings['city'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('city') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Country</label>
                    <input type="text" name="country" value="{{ old('country', $settings['country'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('country') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Country</label>
                    <select name="default_country" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                        @foreach(['PK' => 'Pakistan', 'US' => 'United States (USD)', 'GB' => 'United Kingdom (GBP)', 'EU' => 'European Union (EUR)', 'IN' => 'India (INR)', 'CA' => 'Canada', 'AU' => 'Australia', 'AE' => 'UAE'] as $code => $label)
                            <option value="{{ $code }}" {{ old('default_country', $settings['default_country'] ?? '') === $code ? 'selected' : '' }}>{{ $code }} — {{ $label }}</option>
                        @endforeach
                    </select>
                    @error('default_country') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="sticky bottom-0 bg-[var(--color-paper)] border-t hairline p-4 flex justify-end">
            <button type="submit" class="bg-[var(--color-red)] text-white px-6 py-3 rounded-lg font-semibold hover:bg-[var(--color-red-dark)] flex items-center">
                <i class="fa-solid fa-save mr-2"></i> Save Settings
            </button>
        </div>
    </form>
</div>
@endsection
