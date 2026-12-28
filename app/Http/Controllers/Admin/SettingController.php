<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Modules\Content\Contracts\MediaLibraryServiceInterface;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(protected MediaLibraryServiceInterface $library) {}

    /**
     * Theme colour tokens and their fallbacks. Kept here so every settings page
     * that renders a colour swatch starts from a real value instead of an empty
     * input the admin cannot interpret.
     */
    private const COLOR_DEFAULTS = [
        'color_ink' => '#211F20',
        'color_ink_soft' => '#4a4a4a',
        'color_paper' => '#FFFFFF',
        'color_paper_dim' => '#f5f5f5',
        'color_line' => '#e5e5e5',
        'color_steel' => '#6b6b6b',
        'color_red' => '#DE9500',
        'color_red_dark' => '#FFB000',
        'color_sale' => '#211F20',
    ];

    /** Group (settings.group column) for each text field we persist. */
    private const GROUP_MAP = [
        'store_name' => 'general',
        'store_tagline' => 'general',
        'store_description' => 'general',
        'store_top_bar_message' => 'general',
        'timezone' => 'general',
        'store_email' => 'general',
        'store_phone' => 'general',
        'store_address' => 'general',
        'city' => 'general',
        'country' => 'general',
        'default_country' => 'general',
        'whatsapp' => 'general',
        'business_hours' => 'general',
        'meta_title' => 'seo',
        'meta_description' => 'seo',
        'meta_keywords' => 'seo',
        'currency' => 'display',
        'products_per_page' => 'display',
        'facebook_url' => 'social',
        'instagram_url' => 'social',
        'twitter_url' => 'social',
        'youtube_url' => 'social',
        'tiktok_url' => 'social',
        'returns_enabled' => 'checkout',
        'guest_checkout' => 'checkout',
        'affiliate_enabled' => 'affiliate',
        'low_stock_threshold' => 'inventory',
    ];

    public function index()
    {
        return view('admin.setting.general', ['settings' => $this->loadSettings()]);
    }

    public function account()
    {
        return view('admin.setting.account', ['settings' => $this->loadSettings()]);
    }

    public function theme()
    {
        return view('admin.setting.theme', ['settings' => $this->loadSettings()]);
    }

    public function display()
    {
        return view('admin.setting.display', ['settings' => $this->loadSettings()]);
    }

    public function regional()
    {
        return view('admin.setting.regional', ['settings' => $this->loadSettings()]);
    }

    /**
     * General page: store identity, logos and SEO metadata.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'store_name' => 'nullable|string|max:255',
            'store_tagline' => 'nullable|string|max:255',
            'store_description' => 'nullable|string',
            'store_top_bar_message' => 'nullable|string|max:255',
            'store_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,heic,heif|mimetypes:image/jpeg,image/png,image/gif,image/webp,image/heic,image/heif|max:2048',
            'header_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,heic,heif|mimetypes:image/jpeg,image/png,image/gif,image/webp,image/heic,image/heif|max:2048',
            'footer_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,heic,heif|mimetypes:image/jpeg,image/png,image/gif,image/webp,image/heic,image/heif|max:2048',
            'favicon' => 'nullable|image|mimes:ico,png,jpg,webp|max:500',
            'store_logo_path' => 'nullable|string|max:255',
            'header_logo_path' => 'nullable|string|max:255',
            'footer_logo_path' => 'nullable|string|max:255',
            'favicon_path' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string|max:500',
            'facebook_url' => 'nullable|url',
            'instagram_url' => 'nullable|url',
            'twitter_url' => 'nullable|url',
            'youtube_url' => 'nullable|url',
            'tiktok_url' => 'nullable|url',
            'timezone' => 'nullable|string|max:100',
            'returns_enabled' => 'nullable|boolean',
            'guest_checkout' => 'nullable|boolean',
            'affiliate_enabled' => 'nullable|boolean',
            'low_stock_threshold' => 'nullable|integer|min:0',
        ]);

        $this->persistTextFields($validated);
        $this->persistLogos($request);

        return back()->with('success', 'General settings saved successfully.');
    }

    public function updateAccount(Request $request)
    {
        $request->validate([
            'guest_checkout' => 'nullable|boolean',
            'registration' => 'nullable|boolean',
            'email_verification' => 'nullable|boolean',
            'reviews_enabled' => 'nullable|boolean',
        ]);

        foreach (['guest_checkout', 'registration', 'email_verification', 'reviews_enabled'] as $toggle) {
            Setting::put(
                $toggle,
                $request->boolean($toggle) ? '1' : '0',
                $toggle === 'reviews_enabled' ? 'review' : 'checkout',
            );
        }

        setting_forget();

        return back()->with('success', 'Account settings saved successfully.');
    }

    public function updateTheme(Request $request)
    {
        $validated = $request->validate([
            'color_ink' => 'nullable|string|max:7',
            'color_ink_soft' => 'nullable|string|max:7',
            'color_paper' => 'nullable|string|max:7',
            'color_paper_dim' => 'nullable|string|max:7',
            'color_line' => 'nullable|string|max:7',
            'color_steel' => 'nullable|string|max:7',
            'color_red' => 'nullable|string|max:7',
            'color_red_dark' => 'nullable|string|max:7',
            'color_sale' => 'nullable|string|max:7',
        ]);

        foreach ($validated as $key => $value) {
            Setting::put($key, $value, 'theme');
        }

        setting_forget();

        return back()->with('success', 'Theme colours saved successfully.');
    }

    public function updateDisplay(Request $request)
    {
        $validated = $request->validate([
            'currency' => 'nullable|string|max:10',
            'products_per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $this->persistTextFields($validated);

        return back()->with('success', 'Display settings saved successfully.');
    }

    public function updateRegional(Request $request)
    {
        $validated = $request->validate([
            'timezone' => 'nullable|string|max:100',
            'store_email' => 'nullable|email',
            'store_phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'business_hours' => 'nullable|string|max:255',
            'store_address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'default_country' => 'nullable|string|max:100',
        ]);

        $this->persistTextFields($validated);

        return back()->with('success', 'Regional settings saved successfully.');
    }

    /**
     * Write each validated text field with its configured group. Only fields
     * present in the request are written, so saving one settings page never
     * blanks the others.
     *
     * @param  array<string, mixed>  $fields
     */
    private function persistTextFields(array $fields): void
    {
        try {
            foreach ($fields as $key => $value) {
                // Skip anything without a configured group: file inputs and the
                // Media-picker `*_path` shadow fields reach $validated too, and
                // they must never be written as loose "general" settings.
                if (! array_key_exists($key, self::GROUP_MAP)) {
                    continue;
                }

                Setting::put($key, $value, self::GROUP_MAP[$key]);
            }
        } finally {
            setting_forget();
        }
    }

    private function persistLogos(Request $request): void
    {
        $previous = [];

        try {
            foreach (['store_logo', 'header_logo', 'footer_logo'] as $logoField) {
                $previous[$logoField] = Setting::where('key', $logoField)->value('value');

                if ($request->hasFile($logoField)) {
                    $path = $this->library->store(
                        $request->file($logoField),
                        'image',
                        compress: true,
                        maxWidth: 400,
                        quality: 85
                    )->path;
                    Setting::put($logoField, $path);
                } elseif ($request->filled($logoField.'_path')) {
                    // Reused from the Media Center instead of a fresh upload.
                    Setting::put($logoField, $this->library->organizePath($request->input($logoField.'_path'), 'image'));
                }
            }

            $previous['favicon'] = Setting::where('key', 'favicon')->value('value');

            if ($request->hasFile('favicon')) {
                Setting::put('favicon', $this->library->store($request->file('favicon'), 'image')->path);
            } elseif ($request->filled('favicon_path')) {
                Setting::put('favicon', $this->library->organizePath($request->input('favicon_path'), 'image'));
            }
        } finally {
            setting_forget();
        }

        foreach ($previous as $key => $oldPath) {
            $newPath = Setting::where('key', $key)->value('value');

            if ($oldPath && $oldPath !== $newPath) {
                $this->library->deleteIfUnreferenced($oldPath);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSettings(): array
    {
        $settings = Setting::all()->keyBy('key')->mapWithKeys(fn ($item) => [$item->key => $item->value])->all();

        foreach (self::COLOR_DEFAULTS as $key => $default) {
            $settings[$key] = $settings[$key] ?? $default;
        }

        return $settings;
    }
}
