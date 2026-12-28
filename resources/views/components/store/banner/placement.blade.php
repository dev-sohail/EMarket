@props([
    'slides' => [],
    'variant' => 'hero',
])

@php
    $items = $slides instanceof \Illuminate\Support\Collection ? $slides : collect($slides);
    $duration = (int) ($items->first()['duration'] ?? 5000);
@endphp

@if($items->isEmpty())
    @if($variant === 'hero')
        <x-store.banner.static-hero />
    @endif
@elseif($items->count() === 1)
    <x-store.banner.slide :slide="$items->first()" :variant="$variant" />
@else
    <div class="banner-carousel" data-banner-carousel data-autoplay="{{ $duration }}">
        <div class="banner-carousel-viewport">
            <div class="banner-carousel-track" data-carousel-track>
                @foreach($items as $slide)
                    <div class="banner-carousel-slide" data-carousel-slide data-index="{{ $loop->index }}">
                        <x-store.banner.slide :slide="$slide" :variant="$variant" />
                    </div>
                @endforeach
            </div>
        </div>

        <button type="button" class="banner-carousel-control banner-carousel-prev" data-carousel-prev aria-label="Previous banner">
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        <button type="button" class="banner-carousel-control banner-carousel-next" data-carousel-next aria-label="Next banner">
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>

        <div class="banner-carousel-dots" data-carousel-dots aria-label="Choose banner slide">
            @foreach($items as $slide)
                <button type="button" class="banner-carousel-dot" data-carousel-dot data-index="{{ $loop->index }}"
                        aria-label="Go to slide {{ $loop->iteration }}" @if($loop->first) aria-current="true" @endif></button>
            @endforeach
        </div>
    </div>
@endif
