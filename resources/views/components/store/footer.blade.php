<footer class="bg-[var(--color-ink)] text-white/70 border-t-[3px] border-[var(--color-red)]">
    <div class="max-w-full mx-auto px-6 lg:px-12 py-16 lg:py-20">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-14">
            {{-- Store Info --}}
            @php
                $footerName = setting('store_name', '') ?: 'OrbitTech';
                $footerTagline = setting('store_tagline', '') ?: 'Your Trusted Laptop Store';
                $footerDesc = setting('store_description', '');
                $footerEmail = setting('store_email', '') ?: 'itsorbittech@gmail.com';
                $footerLogo = setting('footer_logo', '') ?: setting('store_logo', '');
            @endphp
            <div>
                @if ($footerLogo)
                    <img src="{{ media_url($footerLogo) }}" alt="{{ $footerName }}" class="h-14 w-auto max-w-56 object-contain mb-3">
                @endif
                <span class="font-display text-white text-2xl font-bold">{{ $footerName }}</span>
                @if ($footerDesc)
                    <p class="text-[15px] leading-relaxed mb-5">{{ $footerDesc }}</p>
                @endif
                @php
                    $footerSocials = array_filter([
                        'facebook' => [setting('facebook_url', ''), 'fa-facebook-f'],
                        'instagram' => [setting('instagram_url', ''), 'fa-instagram'],
                        'twitter' => [setting('twitter_url', ''), 'fa-x-twitter'],
                        'youtube' => [setting('youtube_url', ''), 'fa-youtube'],
                        'tiktok' => [setting('tiktok_url', ''), 'fa-tiktok'],
                    ], fn ($s) => ! empty($s[0]));
                @endphp
                @if ($footerSocials)
                    <div class="flex items-center gap-3 mt-6">
                        @foreach ($footerSocials as $socialName => $social)
                            <a href="{{ $social[0] }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($socialName) }}" class="w-10 h-10 rounded-full bg-white/10 hover:bg-[var(--color-red)] hover:text-white text-white/80 flex items-center justify-center transition"><i class="fa-brands {{ $social[1] }} text-base"></i></a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Visit Us / Store Hours --}}
            <div>
                <h4 class="font-display font-semibold uppercase tracking-[0.14em] text-sm text-[var(--color-red)] mb-5">Visit Us</h4>
                <div class="space-y-3 text-[15px]">
                    <div class="mt-5 overflow-hidden rounded-lg border border-white/15 bg-black/20">
                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-white">
                                <i class="fa-solid fa-map-location-dot text-[var(--color-red)]"></i>
                                Find us
                            </div>
                            <a href="https://maps.app.goo.gl/erM8Rua1GRmYCiRD6" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--color-red)] hover:text-white transition">
                                <i class="fa-solid fa-directions"></i>
                                Directions
                            </a>
                        </div>
                        <iframe src="https://www.google.com/maps/embed?origin=mfe&amp;pb=!1m3!2m1!1s33.6414539,73.0776626!6i18" title="Map showing Basement Shop LG 60, Satellite Town, Rawalpindi" class="block h-56 w-full border-0 sm:h-64 lg:h-72" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen=""></iframe>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-clock text-lg text-[var(--color-red)] mt-0.5"></i>
                        <div>
                            <div class="font-medium text-white">Sat – Thu</div>
                            <div class="text-white/60">12:00 AM – 10:00 PM</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-clock text-lg text-[var(--color-red)] mt-0.5"></i>
                        <div>
                            <div class="font-medium text-white">Friday</div>
                            <div class="text-white/60">2:30 PM – 10:00 PM</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 mt-2 pt-2 border-t border-white/10">
                        <i class="fa-solid fa-phone text-lg text-[var(--color-red)] mt-0.5"></i>
                        <div>
                            <div class="font-medium text-white">WhatsApp / Call</div>
                            <div class="text-white/60 space-y-1">
                                <a href="https://wa.me/923045080004" target="_blank" rel="noopener" class="hover:text-white transition">+92 304 5080004</a>
                                <a href="tel:+923055080004" class="hover:text-white transition">+92 305 5080004</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick Links --}}
            <div>
                <h4 class="font-display font-semibold uppercase tracking-[0.14em] text-sm text-[var(--color-red)] mb-5">Quick Links</h4>
                <ul class="space-y-3 text-[15px]">
                    <li><a href="{{ route('shop') }}" class="hover:text-white transition">Shop</a></li>
                    <li><a href="{{ route('shop', ['sort' => 'newest']) }}" class="hover:text-white transition">New Arrivals</a></li>
                    <li><a href="{{ route('shop', ['sort' => 'best_selling']) }}" class="hover:text-white transition">Best Sellers</a></li>
                    @if(affiliate_enabled())
                        <li><a href="{{ route('affiliate') }}" class="hover:text-white transition">Affiliate Program</a></li>
                    @endif
                </ul>
            </div>

            {{-- Customer Service --}}
            <div>
                <h4 class="font-display font-semibold uppercase tracking-[0.14em] text-sm text-[var(--color-red)] mb-5">Customer Service</h4>
                <ul class="space-y-3 text-[15px]">
                    <li><a href="{{ route('order.track') }}" class="hover:text-white transition">Track Order</a></li>
                    <li><a href="{{ route('store.contact') }}" class="hover:text-white transition">Contact Us</a></li>
<li><a href="{{ route('faq') }}" class="hover:text-white transition">FAQs</a></li>
                    @if(setting('blogs_enabled'))
                        <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">Blog</a></li>
                    @endif
                </ul>
            </div>

            {{-- Accepted payment methods are shown as icons in the bottom bar, driven by the payment_methods table. --}}
        </div>
    </div>

    {{-- Bottom Bar --}}
    <div class="border-t border-white/10">
        <div class="max-w-full mx-auto px-6 lg:px-12 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-[15px]">
            <p>&copy; {{ date('Y') }} {{ setting('store_name', 'OrbitTech') }}. All rights reserved.</p>

            @php($footerPaymentMethods = \App\Models\PaymentMethod::active()->ordered()->get())

            <div class="flex flex-wrap items-center justify-center gap-6">
                @if ($footerPaymentMethods->isNotEmpty())
                    <ul class="flex items-center gap-3" aria-label="Accepted payment methods">
                        @foreach ($footerPaymentMethods as $footerMethod)
                            <li>
                                @if ($footerMethod->iconUrl())
                                    <img src="{{ $footerMethod->iconUrl() }}" alt="{{ $footerMethod->name }}" title="{{ $footerMethod->name }}" class="h-7 w-auto max-w-14 object-contain">
                                @else
                                    <span title="{{ $footerMethod->name }}" aria-label="{{ $footerMethod->name }}" class="text-2xl text-white/70 hover:text-white transition">
                                        <i class="{{ $footerMethod->displayIcon() }}"></i>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <span class="text-sm text-white/50">No payment method is available online right now.</span>
                @endif

                <div class="flex items-center gap-6">
                    <a href="{{ route('page.show', 'privacy-policy') }}" class="hover:text-white transition">Privacy Policy</a>
                    <a href="{{ route('page.show', 'terms') }}" class="hover:text-white transition">Terms of Service</a>
                    <a href="{{ route('page.show', 'return-policy') }}" class="hover:text-white transition">Return Policy</a>
                    <a href="{{ route('page.show', 'delivery-info') }}" class="hover:text-white transition">Delivery Information</a>
                    <!-- <a href="{{ route('page.show', 'refund-policy') }}" class="hover:text-white transition">Refund Policy</a> -->
                </div>
            </div>
        </div>
    </div>
</footer>
