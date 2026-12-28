@props([
    'slide',
    'variant' => 'hero',
])

@php
    $layout = $variant === 'sale' ? 'color' : ($variant === 'promotional' ? 'overlay' : ($slide['layout'] ?? 'split'));
    if (! in_array($layout, ['split', 'overlay', 'background', 'color'], true)) {
        $layout = 'split';
    }

    $fallbackColor = $variant === 'sale' ? 'var(--color-red)' : 'var(--color-ink)';
    $backgroundColor = sanitize_color($slide['colour'] ?? null, $fallbackColor);
    $overlay = number_format(((int) ($slide['overlay_opacity'] ?? 35)) / 100, 2, '.', '');
    $hasVideo = $slide['media_type'] === 'video' && filled($slide['video_url']);
    $hasImage = filled($slide['image_url']);
    $usesFullMedia = in_array($layout, ['overlay', 'background'], true);
    $headingTag = $variant === 'hero' ? 'h1' : 'h2';
@endphp

<section class="banner-surface banner-surface--{{ $layout }} banner-surface--{{ $variant }} text-white" style="background-color: {{ $backgroundColor }};">
    {{-- Background media sits behind all copy and CTA controls. --}}
    @if(($slide['background_type'] ?? 'none') === 'image' && filled($slide['background_image_url']))
        <div class="banner-bg-media" aria-hidden="true">
            <img src="{{ $slide['background_image_url'] }}" alt="" class="banner-media-asset" loading="{{ $variant === 'hero' ? 'eager' : 'lazy' }}">
        </div>
    @elseif(($slide['background_type'] ?? 'none') === 'video' && filled($slide['background_video_url']))
        <div class="banner-bg-media" aria-hidden="true">
            <video class="banner-media-asset" @if($slide['autoplay']) autoplay @endif @if($slide['muted']) muted @endif @if($slide['loop']) loop @endif playsinline preload="metadata">
                <source src="{{ $slide['background_video_url'] }}">
            </video>
        </div>
    @elseif($usesFullMedia && ($hasVideo || $hasImage))
        <div class="banner-bg-media" aria-hidden="true">
            @if($hasVideo)
                <video class="banner-media-asset" @if($slide['autoplay']) autoplay @endif @if($slide['muted']) muted @endif @if($slide['loop']) loop @endif playsinline poster="{{ $slide['poster_url'] }}" preload="metadata">
                    <source src="{{ $slide['video_url'] }}">
                </video>
            @else
                <img src="{{ $slide['image_url'] }}" alt="" class="banner-media-asset" loading="{{ $variant === 'hero' ? 'eager' : 'lazy' }}">
            @endif
        </div>
    @endif

    @if(($slide['background_type'] ?? 'none') !== 'none' || $usesFullMedia || $layout === 'color')
        <div class="banner-overlay" style="background-color: rgba(0,0,0,{{ $overlay }});" aria-hidden="true"></div>
    @endif

    <div class="banner-copy relative z-10 w-full max-w-full mx-auto px-4 sm:px-6 lg:px-12 py-10 sm:py-14 lg:py-20 {{ $layout === 'split' ? 'grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start lg:items-center' : 'flex items-center' }}">
        <div class="{{ $layout === 'split' ? 'lg:col-span-7' : 'max-w-2xl' }}">
            @if(filled($slide['subtitle']))
                <p class="eyebrow text-white/70 mb-3">{{ $slide['subtitle'] }}</p>
            @endif

            @if(filled($slide['title']))
                <{{ $headingTag }} class="font-display text-3xl sm:text-5xl lg:text-6xl font-bold leading-[1.05] tracking-tight">
                    {!! nl2br(e($slide['title'])) !!}
                </{{ $headingTag }}>
            @endif

            @if(filled($slide['description']))
                <p class="text-base sm:text-lg text-white/75 mt-5 max-w-xl">{{ $slide['description'] }}</p>
            @endif

            <div class="flex flex-col sm:flex-row flex-wrap gap-3 mt-8">
                @if(filled($slide['cta_label']))
                    @if(filled($slide['cta_url']))
                        <a href="{{ $slide['cta_url'] }}" class="btn btn-primary w-full sm:w-auto">{{ $slide['cta_label'] }}</a>
                    @else
                        <span class="btn btn-primary w-full sm:w-auto">{{ $slide['cta_label'] }}</span>
                    @endif
                @endif
                @if(filled($slide['cta_secondary_label']))
                    @if(filled($slide['cta_secondary_url']))
                        <a href="{{ $slide['cta_secondary_url'] }}" class="btn btn-outline text-white w-full sm:w-auto">{{ $slide['cta_secondary_label'] }}</a>
                    @else
                        <span class="btn btn-outline text-white w-full sm:w-auto">{{ $slide['cta_secondary_label'] }}</span>
                    @endif
                @endif
            </div>
        </div>

        @if($layout === 'split' && ($hasVideo || $hasImage))
            <div class="lg:col-span-5">
                <div class="banner-media-frame border border-white/15 aspect-[16/9] max-h-64 sm:max-h-80 lg:max-h-none overflow-hidden rounded-lg">
                    @if($hasVideo)
                        <video class="banner-media-asset" @if($slide['autoplay']) autoplay @endif @if($slide['muted']) muted @endif @if($slide['loop']) loop @endif playsinline poster="{{ $slide['poster_url'] }}" preload="metadata" data-banner-video>
                            <source src="{{ $slide['video_url'] }}">
                        </video>
                    @else
                        <picture>
                            @if(filled($slide['mobile_image_url']))
                                <source media="(max-width: 639px)" srcset="{{ $slide['mobile_image_url'] }}">
                            @endif
                            <img src="{{ $slide['image_url'] }}" alt="{{ $slide['title'] }}" class="banner-media-asset" loading="{{ $variant === 'hero' ? 'eager' : 'lazy' }}">
                        </picture>
                    @endif
                </div>
            </div>
        @endif
    </div>
</section>
