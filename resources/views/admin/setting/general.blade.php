@extends('layouts.admin')
@section('title', 'General Settings')
@section('header')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">General Settings</h1>
        <p class="text-sm text-[var(--color-steel)] mt-1">Store identity, logos and SEO metadata.</p>
    </div>
</div>
@endsection
@section('content')
<div class="flex gap-6">
    @include('admin.setting._nav')

    <form method="POST" action="{{ route('admin.settings.update') }}" class="flex-1 min-w-0 space-y-6">
        @csrf @method('PUT')

        {{-- Store identity --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="general">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-house mr-2 text-[var(--color-red)]"></i> Store Information</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Basic information about your store.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Name</label>
                    <input type="text" name="store_name" value="{{ old('store_name', $settings['store_name'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_name') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Tagline</label>
                    <input type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_tagline') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Description</label>
                    <textarea name="store_description" rows="3" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">{{ old('store_description', $settings['store_description'] ?? '') }}</textarea>
                    @error('store_description') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Top Bar Message</label>
                    <input type="text" name="store_top_bar_message" value="{{ old('store_top_bar_message', $settings['store_top_bar_message'] ?? '') }}" placeholder="Free shipping on orders over {{ currency_symbol() }} 99" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('store_top_bar_message') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Displayed in the store top bar. Leave empty to hide.</p>
                </div>
            </div>
        </div>

        {{-- Logos --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="logos">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-image mr-2 text-[var(--color-red)]"></i> Logos &amp; Favicon</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Pick logos and favicon from the Media Center.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Store Logo</label>
                    @if($settings['store_logo'] ?? '')
                        <img src="{{ asset('storage/' . $settings['store_logo']) }}" class="w-20 h-20 object-cover rounded-full mb-2 border hairline" id="logo-preview">
                    @else
                        <div id="logo-preview" class="w-20 h-20 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-2xl"></i>
                        </div>
                    @endif
                    <x-admin.media-picker name="store_logo_path" :value="$settings['store_logo'] ?? ''" target="logo-preview" label="Choose Media" />
                    @error('store_logo') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Select from Media Center.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Favicon</label>
                    @if($settings['favicon'] ?? '')
                        <img src="{{ asset('storage/' . $settings['favicon']) }}" class="w-12 h-12 object-cover rounded-full mb-2 border hairline" id="favicon-preview">
                    @else
                        <div id="favicon-preview" class="w-12 h-12 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-xl"></i>
                        </div>
                    @endif
                    <x-admin.media-picker name="favicon_path" :value="$settings['favicon'] ?? ''" target="favicon-preview" label="Choose Media" />
                    @error('favicon') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Select from Media Center.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Header Logo</label>
                    @if($settings['header_logo'] ?? $settings['store_logo'] ?? '')
                        <img src="{{ asset('storage/' . ($settings['header_logo'] ?? $settings['store_logo'])) }}" class="w-20 h-20 object-cover rounded-full mb-2 border hairline" id="header-logo-preview">
                    @else
                        <div id="header-logo-preview" class="w-20 h-20 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-2xl"></i>
                        </div>
                    @endif
                    <x-admin.media-picker name="header_logo_path" :value="$settings['header_logo'] ?? ''" target="header-logo-preview" label="Choose Media" />
                    @error('header_logo') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Select from Media Center.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Footer Logo</label>
                    @if($settings['footer_logo'] ?? $settings['store_logo'] ?? '')
                        <img src="{{ asset('storage/' . ($settings['footer_logo'] ?? $settings['store_logo'])) }}" class="w-20 h-20 object-cover rounded-full mb-2 border hairline" id="footer-logo-preview">
                    @else
                        <div id="footer-logo-preview" class="w-20 h-20 rounded-full border hairline bg-[var(--color-paper-dim)] flex items-center justify-center mb-2">
                            <i class="fa-solid fa-image text-[var(--color-steel)] text-2xl"></i>
                        </div>
                    @endif
                    <x-admin.media-picker name="footer_logo_path" :value="$settings['footer_logo'] ?? ''" target="footer-logo-preview" label="Choose Media" />
                    @error('footer_logo') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[var(--color-steel)]">Select from Media Center.</p>
                </div>
            </div>
        </div>

        {{-- SEO --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="seo">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-magnifying-glass mr-2 text-[var(--color-red)]"></i> SEO Settings</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Metadata shown in search engines and social shares.</p>
            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Meta Title</label>
                    <input type="text" name="meta_title" value="{{ old('meta_title', $settings['meta_title'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('meta_title') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Meta Description</label>
                    <textarea name="meta_description" rows="2" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">{{ old('meta_description', $settings['meta_description'] ?? '') }}</textarea>
                    @error('meta_description') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1">Meta Keywords</label>
                    <input type="text" name="meta_keywords" value="{{ old('meta_keywords', $settings['meta_keywords'] ?? '') }}" placeholder="ecommerce, shop" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('meta_keywords') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Social --}}
        <div class="bg-[var(--color-paper)] rounded-lg border hairline p-6" id="social">
            <h2 class="font-semibold text-[var(--color-ink)] mb-1 flex items-center"><i class="fa-solid fa-share-nodes mr-2 text-[var(--color-red)]"></i> Social Media</h2>
            <p class="text-xs text-[var(--color-steel)] mb-4">Links to your social profiles.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-facebook text-[var(--color-red)] mr-1"></i>Facebook URL</label>
                    <input type="url" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('facebook_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-instagram text-[var(--color-red)] mr-1"></i>Instagram URL</label>
                    <input type="url" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('instagram_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-x-twitter text-[var(--color-ink)] mr-1"></i>Twitter URL</label>
                    <input type="url" name="twitter_url" value="{{ old('twitter_url', $settings['twitter_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('twitter_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-youtube text-[var(--color-red)] mr-1"></i>YouTube URL</label>
                    <input type="url" name="youtube_url" value="{{ old('youtube_url', $settings['youtube_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('youtube_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-[var(--color-ink-soft)] mb-1"><i class="fa-brands fa-tiktok text-[var(--color-ink)] mr-1"></i>TikTok URL</label>
                    <input type="url" name="tiktok_url" value="{{ old('tiktok_url', $settings['tiktok_url'] ?? '') }}" class="w-full border hairline rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-[var(--color-red)]">
                    @error('tiktok_url') <p class="mt-1 text-sm text-[var(--color-red)]">{{ $message }}</p> @enderror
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
</div>
</section>
@endsection
