@extends('layouts.admin')
@section('title', 'Account Settings')
@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Account Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Customer registration, checkout and review options.</p>
    </div>
</div>
@endsection
@section('content')
<div class="flex gap-6">
    @include('admin.setting._nav')

    <form method="POST" action="{{ route('admin.settings.account.update') }}" class="flex-1 min-w-0 space-y-6">
        @csrf @method('PUT')

        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="account">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-user-gear mr-2 text-[var(--color-red)]"></i> Account Settings</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Customer registration and checkout options.</p>
            <div class="space-y-3">
                <label class="flex items-center justify-between p-3 border hairline rounded-lg cursor-pointer">
                    <div>
                        <span class="text-sm font-medium text-[var(--color-ink-soft)]">Guest Checkout</span>
                        <p class="text-xs text-[var(--color-steel)]">Allow customers to order without an account.</p>
                    </div>
                    <input type="checkbox" name="guest_checkout" value="1" {{ filter_var($settings['guest_checkout'] ?? '', FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }} class="rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
                </label>
                <label class="flex items-center justify-between p-3 border hairline rounded-lg cursor-pointer">
                    <div>
                        <span class="text-sm font-medium text-[var(--color-ink-soft)]">Customer Registration</span>
                        <p class="text-xs text-[var(--color-steel)]">Allow new customers to create an account.</p>
                    </div>
                    <input type="checkbox" name="registration" value="1" {{ filter_var($settings['registration'] ?? '', FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }} class="rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-[var(--color-red)]">
                </label>
                <label class="flex items-center justify-between p-4 border hairline rounded-lg cursor-pointer transition-all">
                    <div>
                        <span class="text-sm font-medium text-[var(--color-ink-soft)]">Email Verification</span>
                        <p class="text-xs text-[var(--color-steel)]">Require customers to verify their email.</p>
                    </div>
                    <input type="checkbox" name="email_verification" value="1" {{ filter_var($settings['email_verification'] ?? '', FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }} class="w-5 h-5 rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-2 focus:ring-[var(--color-red)] focus:ring-offset-0">
                </label>
                <label class="flex items-center justify-between p-4 border hairline rounded-lg cursor-pointer transition-all">
                    <div>
                        <span class="text-sm font-medium text-[var(--color-ink-soft)]">Show Reviews</span>
                        <p class="text-xs text-[var(--color-steel)]">Display customer reviews on product pages and product cards.</p>
                    </div>
                    <input type="checkbox" name="reviews_enabled" value="1" {{ filter_var($settings['reviews_enabled'] ?? '', FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }} class="w-5 h-5 rounded border-[var(--color-line)] text-[var(--color-red)] focus:ring-2 focus:ring-[var(--color-red)] focus:ring-offset-0">
                </label>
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
