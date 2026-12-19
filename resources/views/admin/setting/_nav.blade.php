@php
    $settingsNav = [
        ['label' => 'General', 'route' => 'admin.settings.index', 'icon' => 'fa-solid fa-sliders'],
        ['label' => 'Account Settings', 'route' => 'admin.settings.account', 'icon' => 'fa-solid fa-user-gear'],
        ['label' => 'Order Settings', 'route' => 'admin.orders.settings', 'icon' => 'fa-solid fa-file-lines'],
        ['label' => 'Shipping Settings', 'route' => 'admin.shipping.settings', 'icon' => 'fa-solid fa-truck-fast'],
        ['label' => 'Tax Settings', 'route' => 'admin.tax.settings', 'icon' => 'fa-solid fa-percent'],
        ['label' => 'Returns Settings', 'route' => 'admin.returns.settings', 'icon' => 'fa-solid fa-rotate-left'],
        ['label' => 'Invoice Settings', 'route' => 'admin.invoices.settings', 'icon' => 'fa-solid fa-file-invoice'],
        ['label' => 'Theme Colors', 'route' => 'admin.settings.theme', 'icon' => 'fa-solid fa-palette'],
        ['label' => 'Display Settings', 'route' => 'admin.settings.display', 'icon' => 'fa-solid fa-display'],
        ['label' => 'Regional Settings', 'route' => 'admin.settings.regional', 'icon' => 'fa-solid fa-globe'],
    ];
    $currentRoute = request()->route()?->getName();
@endphp
<aside class="w-64 flex-shrink-0">
    <nav class="sticky top-6 bg-[var(--color-paper)] rounded-lg border hairline p-3 space-y-1 max-h-[calc(100vh-8rem)] overflow-y-auto">
        <p class="px-3 text-xs font-semibold text-[var(--color-steel)] uppercase tracking-wider mb-2">Settings</p>
        @foreach($settingsNav as $navItem)
            <a href="{{ route($navItem['route']) }}" class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors {{ $currentRoute === $navItem['route'] ? 'bg-[var(--color-paper-dim)] font-medium text-[var(--color-ink)]' : 'text-[var(--color-ink-soft)] hover:bg-[var(--color-paper-dim)]' }}">
                <i class="{{ $navItem['icon'] }} mr-2 w-4 text-center text-[var(--color-steel)]"></i>
                {{ $navItem['label'] }}
            </a>
        @endforeach
    </nav>
</aside>
