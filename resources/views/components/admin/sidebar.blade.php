{{-- Admin Sidebar --}}
<aside id="admin-sidebar" class="sidebar w-64 flex-shrink-0 transform lg:transform-none transition-transform duration-200 -translate-x-full lg:translate-x-0 fixed lg:static h-full z-30 overflow-y-auto">
    {{-- Logo --}}
    <div class="p-4 border-b sidebar-border">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
            <div class="w-8 h-8 bg-[var(--color-red)] rounded flex items-center justify-center text-white font-bold text-sm font-display">{{ substr(config('app.name', ''), 0, 1) }}</div>
            <span class="text-white font-display font-semibold text-lg tracking-tight">{{ config('app.name', '') }}</span>
        </a>
    </div>

    {{-- Navigation --}}
    <nav class="p-3 space-y-1">
        @foreach($adminMenuSections ?? [] as $section)
            @php
                $sectionLabel = $section['label'] ?? '';
                $isCollapsible = ! empty($section['collapsible']) && $sectionLabel !== '';
            @endphp
            @if($sectionLabel !== '')
                @if($isCollapsible)
                    <details class="pt-3 group" {{ ! empty($section['active']) ? 'open' : '' }}>
                        <summary class="sidebar-section flex items-center gap-2 px-3 py-2 rounded cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden">
                            <span class="text-xs font-semibold uppercase tracking-wider flex-1">{{ $sectionLabel }}</span>
                            <svg class="w-4 h-4 transition-transform group-open:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </summary>
                        <div class="mt-1 space-y-1">
                            @foreach($section['items'] as $item)
                                <a href="{{ $item['url'] }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded pl-6 {{ $item['active'] ? 'sidebar-link active' : '' }}">
                                    @if(str_starts_with((string) $item['icon'], 'fa-'))
                                        <i class="{{ $item['icon'] }} text-lg w-5 h-5 flex items-center justify-center"></i>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $item['icon'] }}"/></svg>
                                    @endif
                                    {{ $item['label'] }}
                                    @if(($item['badge_count'] ?? 0) > 0)
                                        <span class="ml-auto bg-[var(--color-red)] text-white text-xs px-2 py-0.5 rounded-full">{{ $item['badge_count'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </details>
                @else
                    <div class="pt-3">
                        <p class="px-3 text-xs font-semibold sidebar-section uppercase tracking-wider mb-2">{{ $sectionLabel }}</p>
                        @foreach($section['items'] as $item)
                            <a href="{{ $item['url'] }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded {{ $item['active'] ? 'sidebar-link active' : '' }}">
                                @if(str_starts_with((string) $item['icon'], 'fa-'))
                                    <i class="{{ $item['icon'] }} text-lg w-5 h-5 flex items-center justify-center"></i>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $item['icon'] }}"/></svg>
                                @endif
                                {{ $item['label'] }}
                                @if(($item['badge_count'] ?? 0) > 0)
                                    <span class="ml-auto bg-[var(--color-red)] text-white text-xs px-2 py-0.5 rounded-full">{{ $item['badge_count'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            @else
                @foreach($section['items'] as $item)
                    <a href="{{ $item['url'] }}" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded {{ $item['active'] ? 'sidebar-link active' : '' }}">
                        @if(str_starts_with((string) $item['icon'], 'fa-'))
                            <i class="{{ $item['icon'] }} text-lg w-5 h-5 flex items-center justify-center"></i>
                        @else
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $item['icon'] }}"/></svg>
                        @endif
                        {{ $item['label'] }}
                        @if(($item['badge_count'] ?? 0) > 0)
                            <span class="ml-auto bg-[var(--color-red)] text-white text-xs px-2 py-0.5 rounded-full">{{ $item['badge_count'] }}</span>
                        @endif
                    </a>
                @endforeach
            @endif
        @endforeach
    </nav>
</aside>
