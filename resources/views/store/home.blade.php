@extends('layouts.store')

@section('title', 'Home')

@section('hero')
<x-store.banner.placement :slides="$homepageBanners" variant="hero" />
@endsection

@section('content')

{{-- Promotional Banner --}}
@php
    $promoImage = setting('home_promo_image', '');
    $promoUrl = media_url($promoImage);
@endphp
@if($promoUrl && media_exists($promoImage))
<section class="max-w-full mx-auto px-4 py-8 sm:py-12">
    <img src="{{ $promoUrl }}" alt="Power Your Work. Upgrade Without Overpaying." class="w-full h-auto object-cover rounded-lg border hairline shadow-lg" loading="lazy">
</section>
@endif

{{-- Categories Grid --}}
@if($categories->isNotEmpty())
<section class="max-w-full mx-auto px-4 py-12">
    <h2 class="font-display text-2xl font-bold text-[var(--color-ink)] mb-6">Shop by Category</h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-px bg-[var(--color-line)] border hairline">
        @foreach($categories->take(6) as $category)
            <a href="{{ route('category.show', $category->slug) }}" class="group bg-[var(--color-paper)] hover:bg-[var(--color-ink)] transition p-6 text-center">
                <div class="w-14 h-14 mx-auto flex items-center justify-center mb-3 overflow-hidden">
                    @if($category->image)
                        <img src="{{ media_url($category->image) }}" alt="{{ $category->name }}" class="w-14 h-14 object-cover rounded" loading="lazy">
                    @else
                        <i class="fa-solid fa-box text-2xl text-[var(--color-red)] group-hover:text-white transition"></i>
                    @endif
                </div>
                <h3 class="font-medium text-sm text-[var(--color-ink)] group-hover:text-white transition">{{ $category->name }}</h3>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Flash Sales --}}
@if($flashSales->isNotEmpty())
    <section class="max-w-full mx-auto px-4 py-12">
        <div class="flex items-center justify-between mb-6 border-b hairline pb-4">
            <h2 class="font-display text-2xl font-bold text-[var(--color-ink)]">
                <i class="fa-solid fa-bolt text-[var(--color-red)] mr-2"></i>Flash Sales
            </h2>
            <a href="{{ route('flash-sales.index') }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium text-sm">View All →</a>
        </div>
        <div class="space-y-8">
            @foreach($flashSales as $flashSale)
                <div class="border hairline p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 class="font-display text-xl font-bold text-[var(--color-ink)]">{{ $flashSale->name }}</h3>
                            <p class="text-sm text-[var(--color-steel)]">
                                {{ $flashSale->starts_at?->format('M d, Y H:i') }} — {{ $flashSale->ends_at?->format('M d, Y H:i') }}
                            </p>
                        </div>
                        <a href="{{ route('flash-sales.show', $flashSale) }}" class="text-sm font-medium text-[var(--color-red)] hover:text-[var(--color-red-dark)]">
                            View Deals →
                        </a>
                    </div>
                    @if($flashSale->products->isNotEmpty())
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                            @foreach($flashSale->products->take(4) as $product)
                                @include('components.store.product-card', [
                                    'product' => $product,
                                    'flashPrice' => $product->pivot->flash_price ?? $flashSale->sale_price,
                                    'flashOriginalPrice' => $product->base_price,
                                    'badgeText' => 'Flash Sale',
                                ])
                            @endforeach
                        </div>
                    @else
                        <a href="{{ route('flash-sales.show', $flashSale) }}" class="btn btn-primary">View Sale</a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif

{{-- Featured Products --}}
@if($featuredProducts->isNotEmpty())    
<section id="featured" class="max-w-full mx-auto px-4 py-12">
    <div class="flex items-center justify-between mb-6 border-b hairline pb-4">
        <h2 class="font-display text-2xl font-bold text-[var(--color-ink)]">Featured Products</h2>
        <a href="{{ route('shop', ['featured' => 1]) }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium text-sm">View All →</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
        @foreach($featuredProducts as $product)
            @include('components.store.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endif

{{-- Promotional Banners --}}
<x-store.banner.placement :slides="$promotionalBanners" variant="promotional" />

{{-- Sale Banners --}}
<x-store.banner.placement :slides="$saleBanners" variant="sale" />

{{-- New Arrivals --}}
@if($newArrivals->isNotEmpty())
<section class="max-w-full mx-auto px-4 py-12">
    <div class="flex items-center justify-between mb-6 border-b hairline pb-4">
        <h2 class="font-display text-2xl font-bold text-[var(--color-ink)]">New Arrivals</h2>
        <a href="{{ route('shop', ['sort' => 'newest']) }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium text-sm">View All →</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
        @foreach($newArrivals as $product)
            @include('components.store.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@else
<section class="max-w-full mx-auto px-4 py-12">
    <div class="flex items-center justify-between mb-6 border-b hairline pb-4">
        <h2 class="font-display text-2xl font-bold text-[var(--color-ink)]">New Arrivals</h2>
        <a href="{{ route('shop', ['sort' => 'newest']) }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium text-sm">View All →</a>
    </div>
    <p class="text-sm text-[var(--color-steel)]">No new arrivals at the moment. Please check back later.</p>
</section>
@endif

{{-- Best Sellers --}}
@if($bestSellers->isNotEmpty())
<section class="max-w-full mx-auto px-4 py-12">
    <div class="flex items-center justify-between mb-6 border-b hairline pb-4">
        <h2 class="font-display text-2xl font-bold text-[var(--color-ink)]">Best Sellers</h2>
        <a href="{{ route('shop', ['sort' => 'best_selling']) }}" class="text-[var(--color-red)] hover:text-[var(--color-red-dark)] font-medium text-sm">View All →</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
        @foreach($bestSellers as $product)
            @include('components.store.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endif

{{-- Footer Banners --}}
<x-store.banner.placement :slides="$footerBanners" variant="footer" />

{{-- Trust / Benefits --}}
@if(setting('trust_section_enabled', '1'))
<section class="bg-[var(--color-ink)] text-white py-12">
    <div class="max-w-full mx-auto px-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            @foreach(\App\Models\TrustBenefit::where('is_active', true)->orderBy('sort_order')->get() as $benefit)
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 border border-[var(--color-red)] flex items-center justify-center flex-shrink-0">
                        <i class="{{ $benefit->icon }} text-2xl text-[var(--color-red)]"></i>
                    </div>
                    <div>
                        <h4 class="font-semibold">{{ $benefit->title }}</h4>
                        <p class="text-sm text-white/60">{{ $benefit->description }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
