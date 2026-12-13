<footer class="bg-[var(--color-ink)] text-white/70 border-t-[3px] border-[var(--color-red)]">
    <div class="max-w-full mx-auto px-6 lg:px-12 py-16 lg:py-20">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-14">
            {{-- Store Info --}}
            @php
                $footerName = setting('store_name', '') ?: 'OrbitTech';
                $footerTagline = setting('store_tagline', '') ?: 'Your Trusted Laptop Store';
                $footerDesc = setting('store_description', '');
                $footerPhone = setting('store_phone', '') ?: '+92 304 5080004';
                $footerWhatsapp = setting('whatsapp', '') ?: $footerPhone;
                $footerEmail = setting('store_email', '') ?: 'itsorbittech@gmail.com';
                $footerAddress = setting('store_address', '');
                $footerLogo = setting('footer_logo', '') ?: setting('store_logo', '');
                $waDigits = preg_replace('/[^0-9]/', '', $footerWhatsapp);
            @endphp
            <div>
                @if ($footerLogo)
                    <img src="{{ asset('storage/' . $footerLogo) }}" alt="{{ $footerName }}" class="h-14 w-auto max-w-56 object-contain mb-3">
                @endif
                <span class="font-display text-white text-2xl font-bold">{{ $footerName }}</span>
                <span class="block h-1 w-12 bg-[var(--color-red)] mt-2 mb-3 rounded"></span>
                <p class="text-base font-medium text-white/90 mb-2">{{ $footerTagline }}</p>
                @if ($footerDesc)
                    <p class="text-[15px] leading-relaxed mb-5">{{ $footerDesc }}</p>
                @endif
                <ul class="space-y-3.5 text-[15px]">
                    <li class="flex items-center gap-2.5">
                        <i class="fa-solid fa-phone text-lg text-[var(--color-red)]"></i>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}" class="hover:text-white transition">{{ $footerPhone }}</a>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <i class="fa-brands fa-whatsapp text-lg text-[var(--color-red)]"></i>
                        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="hover:text-white transition">{{ $footerWhatsapp }}</a>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <i class="fa-solid fa-envelope text-lg text-[var(--color-red)]"></i>
                        <a href="mailto:{{ $footerEmail }}" class="hover:text-white transition">{{ $footerEmail }}</a>
                    </li>
                    @if ($footerAddress)
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-location-dot text-lg text-[var(--color-red)] mt-0.5"></i>
                            <span class="leading-relaxed">{{ $footerAddress }}</span>
                        </li>
                    @endif
                </ul>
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
                    @if(setting('blogs_enabled'))
                        <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">Blog</a></li>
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
                    <!-- <li><a href="{{ route('page.show', 'shipping-policy') }}" class="hover:text-white transition">Shipping & Returns</a></li> -->
<li><a href="{{ route('page.show', 'return-policy') }}" class="hover:text-white transition">Return Policy</a></li>
                        <li><a href="{{ route('page.show', 'delivery-info') }}" class="hover:text-white transition">Delivery Information</a></li>
                </ul>
            </div>

            {{-- Payment Info.

                 Driven by the payment_methods table, not hardcoded. This block
                 previously always advertised COD with a literal "COD" badge,
                 so deactivating the cod method in the admin left the storefront
                 promising a payment option that checkout no longer offers
                 (CheckoutController only offers PaymentMethod::active()). It
                 also interpolated default_country — a two-letter code, hence
                 "across GB" — and implied COD was tied to that country, which
                 nothing enforces. --}}
            <div>
                <h4 class="font-display font-semibold uppercase tracking-[0.14em] text-sm text-[var(--color-red)] mb-5">Payment Method</h4>

                @php($footerPaymentMethods = \App\Models\PaymentMethod::active()->ordered()->get())

                @if ($footerPaymentMethods->isEmpty())
                    <p class="text-sm text-white/50">No payment method is available online right now. Please contact us to arrange payment.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($footerPaymentMethods as $footerMethod)
                            <li>
                                <div class="flex items-center gap-3">
                                    <div class="bg-white/10 rounded-lg px-3.5 py-2 text-sm font-semibold text-white border border-white/10">
                                        {{ $footerMethod->is_cod ? 'COD' : \Illuminate\Support\Str::upper($footerMethod->name) }}
                                    </div>
                                    <span class="text-sm text-white/50">{{ \Illuminate\Support\Str::limit($footerMethod->description, 40) }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    {{-- Bottom Bar --}}
    <div class="border-t border-white/10">
        <div class="max-w-full mx-auto px-6 lg:px-12 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-[15px]">
            <p>&copy; {{ date('Y') }} {{ setting('store_name', 'OrbitTech') }}. All rights reserved.</p>
            <div class="flex items-center gap-6">
                <a href="{{ route('page.show', 'privacy-policy') }}" class="hover:text-white transition">Privacy Policy</a>
                <a href="{{ route('page.show', 'terms') }}" class="hover:text-white transition">Terms of Service</a>
                <!-- <a href="{{ route('page.show', 'refund-policy') }}" class="hover:text-white transition">Refund Policy</a> -->
            </div>
        </div>
    </div>
</footer>
