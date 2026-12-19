<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * Regression guard for the split admin settings screens
 * (resources/views/admin/setting/{general,account,theme,display,regional}.blade.php).
 *
 * The single settings page was replaced by one page per section. These tests
 * keep the defects that page shipped before from creeping back into the new
 * pages:
 *
 *  1. Each page hand-rolled its own session('success') / $errors->any() banners
 *     on top of components/admin/alerts.blade.php (included by layouts.admin),
 *     so every flash and every validation message rendered twice.
 *  2. The theme colour grid drifted out of nesting depth: a stray </div> closed
 *     each cell twice, which closed the grid and the card early and pushed the
 *     remaining swatches out of the section.
 *  3. The colour pickers fell out of step with the script that drives them:
 *     setupColorPickers() needs a `.color-hex` label and a swatch div next to
 *     each input[type=color].
 *  4. The colour labels showed "Ink --color-ink" only: a raw token with no clue
 *     what it paints, so the only safe-looking edit was to leave it alone.
 */
class AdminSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    /** Section ids the General page renders, in DOM order. */
    private const GENERAL_SECTIONS = [
        'general',
        'logos',
        'seo',
        'social',
    ];

    /** Theme colour keys, one picker + hex label + swatch each. */
    private const COLOURS = [
        'color_ink',
        'color_ink_soft',
        'color_paper',
        'color_paper_dim',
        'color_line',
        'color_steel',
        'color_red',
        'color_red_dark',
        'color_sale',
    ];

    /**
     * The wording shown between each colour name and its --color-* token. An
     * admin picking here is choosing a token, not a hue, so the label has to
     * say what the token paints. Values are decoded text; the template holds
     * the escaped form (&amp;).
     */
    private const PURPOSES = [
        'color_ink' => 'Primary text',
        'color_ink_soft' => 'Secondary text',
        'color_paper' => 'Page background',
        'color_paper_dim' => 'Subtle surfaces',
        'color_line' => 'Borders & dividers',
        'color_steel' => 'Muted text',
        'color_red' => 'Brand accent',
        'color_red_dark' => 'Accent hover',
        'color_sale' => 'Sale & success',
    ];

    /**
     * Every setting each page must post, keyed by the page's admin path, so a
     * redesign cannot silently drop a field.
     */
    private const PAGE_FIELDS = [
        '/admin/settings' => [
            'store_name', 'store_tagline', 'store_description', 'store_top_bar_message',
            'store_logo', 'store_logo_path', 'favicon', 'favicon_path',
            'header_logo', 'header_logo_path', 'footer_logo', 'footer_logo_path',
            'meta_title', 'meta_description', 'meta_keywords',
            'facebook_url', 'instagram_url', 'twitter_url', 'youtube_url', 'tiktok_url',
        ],
        '/admin/settings/account' => [
            'guest_checkout', 'registration', 'email_verification', 'reviews_enabled',
        ],
        '/admin/settings/theme' => self::COLOURS,
        '/admin/settings/display' => [
            'currency', 'products_per_page',
        ],
        '/admin/settings/regional' => [
            'timezone', 'store_email', 'store_phone', 'whatsapp', 'business_hours',
            'store_address', 'city', 'country', 'default_country',
        ],
    ];

    protected function admin(): User
    {
        $admin = User::factory()->create([
            'email' => 'settings-admin@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $role = Role::create(['name' => 'Admin', 'slug' => 'admin', 'description' => 'Test role']);
        $admin->assignRole('Admin');

        // config('admin.route_permissions') gates every settings.* route on
        // settings.view / settings.update.
        foreach (['settings.view', 'settings.update'] as $name) {
            $role->permissions()->attach(
                Permission::create([
                    'name' => $name,
                    'slug' => str_replace('.', '-', $name),
                    'group_name' => 'settings',
                ])->getKey()
            );
        }

        return $admin;
    }

    protected function page(User $admin, string $path = '/admin/settings'): string
    {
        return $this->actingAs($admin, 'admin')
            ->get($path)
            ->assertOk()
            ->getContent();
    }

    /**
     * Return the markup of the `<div id="$id">` element, matched by nesting
     * depth rather than by "the next </div>".
     *
     * A stray </div> closes a section early and lets the following section
     * bleed into it, so anything that only counts closing tags still reports a
     * balanced document. Walking the depth is what actually catches it.
     */
    protected function section(string $html, string $id): string
    {
        // Script bodies and comments must not feed the depth counter.
        $html = preg_replace('/<script\b.*?<\/script>/s', '', $html) ?? $html;
        $html = preg_replace('/<!--.*?-->/s', '', $html) ?? $html;

        $at = strpos($html, 'id="'.$id.'"');

        if ($at === false) {
            return '';
        }

        $start = strrpos(substr($html, 0, $at), '<div');

        if ($start === false) {
            return '';
        }

        $depth = 0;
        $cursor = $start;

        while (preg_match('/<div\b|<\/div>/', $html, $matches, PREG_OFFSET_CAPTURE, $cursor) === 1) {
            [$token, $position] = $matches[0];

            $depth += $token === '</div>' ? -1 : 1;
            $cursor = $position + strlen($token);

            if ($depth === 0) {
                return substr($html, $start, $cursor - $start);
            }
        }

        // Never closed: return the tail so callers can see what it swallowed.
        return substr($html, $start);
    }

    public function test_every_settings_page_renders(): void
    {
        $admin = $this->admin();

        foreach (array_keys(self::PAGE_FIELDS) as $path) {
            $this->actingAs($admin, 'admin')->get($path)->assertOk();
        }
    }

    public function test_the_general_page_renders_every_section_exactly_once(): void
    {
        $html = $this->page($this->admin());

        foreach (self::GENERAL_SECTIONS as $id) {
            $this->assertSame(
                1,
                substr_count($html, 'id="'.$id.'"'),
                "The #{$id} section must be rendered exactly once."
            );
        }
    }

    public function test_a_misplaced_closing_tag_cannot_nest_two_sections(): void
    {
        $html = $this->page($this->admin());

        $this->assertSame(
            substr_count($html, '<div'),
            substr_count($html, '</div>'),
            'Every opened <div> must be closed: a stray </div> swallows the markup that follows it.'
        );

        foreach (self::GENERAL_SECTIONS as $index => $id) {
            $next = self::GENERAL_SECTIONS[$index + 1] ?? null;

            if ($next === null) {
                continue;
            }

            $this->assertStringNotContainsString(
                'id="'.$next.'"',
                $this->section($html, $id),
                "The #{$id} card must close before #{$next} opens; a missing or stray </div> nests them."
            );
        }
    }

    public function test_every_settings_page_posts_its_fields_exactly_once(): void
    {
        $admin = $this->admin();

        foreach (self::PAGE_FIELDS as $path => $fields) {
            $html = $this->page($admin, $path);

            foreach ($fields as $field) {
                // Match only real form controls: the Media picker also carries
                // the field name on a data-media-picker-name attribute, which
                // is not a posted field and must not be miscounted.
                $count = preg_match_all(
                    '/<(?:input|select|textarea)\b[^>]*\bname="'.preg_quote($field, '/').'"/i',
                    $html
                );

                $this->assertSame(
                    1,
                    $count,
                    "{$path} must post exactly one {$field} field."
                );
            }
        }
    }

    public function test_each_theme_colour_has_a_hex_label_and_a_swatch(): void
    {
        $theme = $this->section($this->page($this->admin(), '/admin/settings/theme'), 'theme');

        $this->assertNotSame('', $theme, 'The #theme section is missing.');

        foreach (self::COLOURS as $key) {
            $this->assertMatchesRegularExpression(
                '/name="'.$key.'"[^>]*>.*?<span class="color-hex[^"]*">/s',
                $theme,
                "The {$key} picker must keep a .color-hex label beneath it; setupColorPickers() reads that element."
            );
        }

        $this->assertSame(
            count(self::COLOURS),
            substr_count($theme, 'class="color-hex'),
            'Every swatch must have exactly one hex label.'
        );
    }

    public function test_every_theme_colour_label_states_its_purpose_before_its_token(): void
    {
        $theme = $this->section($this->page($this->admin(), '/admin/settings/theme'), 'theme');

        foreach (self::COLOURS as $key) {
            // color_ink_soft -> --color-ink-soft
            $token = '--'.str_replace('_', '-', $key);

            $this->assertSame(
                1,
                preg_match(
                    '/<label\b[^>]*>\s*[^<]+<span\b[^>]*>([^<]+)<\/span>\s*'
                        .'<span\b[^>]*>'.preg_quote($token, '/').'<\/span>\s*<\/label>/',
                    $theme,
                    $matches
                ),
                "The {$key} label must read \"Name <purpose> {$token}\", "
                    .'so the admin knows which token they are repainting.'
            );

            $this->assertSame(
                self::PURPOSES[$key],
                html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                "The {$key} label must state its real purpose, not a copy-pasted one."
            );
        }
    }

    public function test_a_successful_save_flashes_the_message_once_and_persists_the_value(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings', ['store_name' => 'Regression Shop'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Regression Shop', Setting::where('key', 'store_name')->value('value'));

        $html = $this->page($admin);

        $this->assertSame(
            1,
            substr_count($html, 'General settings saved successfully.'),
            'layouts.admin already renders the flash through components/admin/alerts; the page must not repeat it.'
        );
    }

    public function test_a_theme_save_only_writes_the_colour_group(): void
    {
        $admin = $this->admin();

        Setting::put('store_name', 'Keep Me', 'general');

        $this->actingAs($admin, 'admin')
            ->put('/admin/settings/theme', ['color_ink' => '#123456'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Keep Me', setting('store_name'));
        $this->assertSame('#123456', Setting::where('key', 'color_ink')->value('value'));
        $this->assertSame('theme', Setting::where('key', 'color_ink')->value('group'));
    }

    public function test_validation_failures_are_summarised_once(): void
    {
        // The error bag does not survive the array session driver's round-trip
        // in this environment, so render the page with the bag injected the
        // way components/admin/alerts is exercised elsewhere in the suite.
        $html = view('admin.setting.general', [
            'settings' => [],
            'cspNonce' => '',
            'errors' => (new ViewErrorBag)->put(
                'default',
                new MessageBag(['facebook_url' => ['The facebook url field must be a valid URL.']]),
            ),
        ])->render();

        $this->assertSame(
            1,
            substr_count($html, 'with this form.'),
            'The validation summary must be rendered once, by components/admin/alerts.'
        );

        // The summary shows a count only; the single failing field is reported
        // inline by its @error message.
        $this->assertSame(
            1,
            substr_count($html, 'must be a valid URL'),
            'The failing field must be reported inline exactly once.'
        );
    }
}
