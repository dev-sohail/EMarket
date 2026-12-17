<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSidebarTest extends TestCase
{
    use RefreshDatabase;

    protected function superAdmin(): User
    {
        $admin = User::factory()->create([
            'email' => 'super@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Test role']);
        $admin->assignRole('Super Admin');

        // Super Admin holds every permission mapped in config/admin.php so no
        // sidebar link is filtered for them.
        foreach (array_unique(array_values(config('admin.route_permissions', []))) as $name) {
            $role->permissions()->attach(Permission::create([
                'name' => $name,
                'slug' => str_replace('.', '-', $name),
                'group_name' => 'super_admin',
            ])->getKey());
        }

        return $admin;
    }

    protected function limitedAdmin(): User
    {
        $admin = User::factory()->create([
            'email' => 'limited@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        Role::create(['name' => 'Limited', 'slug' => 'limited', 'description' => 'Test role']);
        $admin->assignRole('Limited');

        return $admin;
    }

    /**
     * Opening tags of the sidebar menu links (class contains sidebar-link).
     *
     * @return array<int, string>
     */
    private function menuLinks(string $html): array
    {
        // Full anchors (opening tag + inner content) so badges are included.
        preg_match_all('/<a\b[^>]*class="[^"]*sidebar-link[^"]*"[^>]*>.*?<\/a>/is', $html, $m);

        return $m[0] ?? [];
    }

    private function href(string $anchor): string
    {
        return preg_match('/href="([^"]*)"/', $anchor, $m) ? $m[1] : '';
    }

    private function anchorByHref(array $anchors, string $url): ?string
    {
        foreach ($anchors as $anchor) {
            if ($this->href($anchor) === $url) {
                return $anchor;
            }
        }

        return null;
    }

    private function isActive(string $anchor): bool
    {
        return str_contains($anchor, 'sidebar-link active');
    }

    public function test_super_admin_sees_every_configured_route_url(): void
    {
        $this->actingAs($this->superAdmin(), 'admin');

        $html = $this->get('/admin')->getContent();

        foreach (config('admin_menu.sections') as $section) {
            foreach ($section['items'] as $item) {
                $this->assertStringContainsString(
                    route($item['route']),
                    $html,
                    "Sidebar is missing link [{$item['label']}] -> [{$item['route']}]"
                );
            }
        }
    }

    public function test_limited_role_hides_unpermitted_menu_items(): void
    {
        $this->actingAs($this->limitedAdmin(), 'admin');

        $links = $this->menuLinks($this->get('/admin')->getContent());
        $hrefs = array_map(fn ($a) => $this->href($a), $links);

        // Orders (orders.view) and Products (products.view) are mapped and the
        // limited role lacks them, so their index links must not render. Match
        // the exact href so the visible /admin/orders/settings and
        // /admin/products/... sub-pages don't false-positive.
        $this->assertNotContains(route('admin.orders.index'), $hrefs);
        $this->assertNotContains(route('admin.products.index'), $hrefs);

        // Dashboard is unmapped, so it stays visible to any roled admin.
        $this->assertContains(route('admin.dashboard'), $hrefs);
    }

    public function test_active_item_on_orders_settings_is_order_settings_only(): void
    {
        $this->actingAs($this->superAdmin(), 'admin');

        $links = $this->menuLinks($this->get('/admin/orders/settings')->getContent());

        $orderSettings = $this->anchorByHref($links, route('admin.orders.settings'));
        $this->assertNotNull($orderSettings, 'Order Settings link missing.');
        $this->assertTrue($this->isActive($orderSettings), 'Order Settings should be active.');

        // Orders link is rendered for a super admin but must NOT be active
        // (the .index wildcard must not outrank the exact settings match).
        $orders = $this->anchorByHref($links, route('admin.orders.index'));
        $this->assertNotNull($orders, 'Orders link missing for super admin.');
        $this->assertFalse($this->isActive($orders), 'Orders should not be active on the settings page.');
    }

    public function test_dashboard_is_not_active_on_products_page(): void
    {
        $this->actingAs($this->superAdmin(), 'admin');

        $links = $this->menuLinks($this->get('/admin/products')->getContent());

        $products = $this->anchorByHref($links, route('admin.products.index'));
        $this->assertNotNull($products, 'Products link missing.');
        $this->assertTrue($this->isActive($products), 'Products should be active.');

        // Dashboard link renders but must not be active (no admin.* wildcard
        // derived from a non-.index route).
        $dashboard = $this->anchorByHref($links, route('admin.dashboard'));
        $this->assertNotNull($dashboard, 'Dashboard link missing.');
        $this->assertFalse($this->isActive($dashboard), 'Dashboard should not be active on the products page.');
    }

    public function test_enquiries_badge_renders_when_unread_enquiries_exist(): void
    {
        $this->actingAs($this->superAdmin(), 'admin');

        foreach (range(1, 3) as $i) {
            Enquiry::create([
                'name' => "Visitor {$i}",
                'email' => "visitor{$i}@example.test",
                'subject' => "Test enquiry {$i}",
                'message' => 'Hello',
                'status' => 'new',
            ]);
        }

        $links = $this->menuLinks($this->get('/admin')->getContent());
        $enquiries = $this->anchorByHref($links, route('admin.enquiries.index'));

        $this->assertNotNull($enquiries, 'Enquiries link missing.');
        $this->assertStringContainsString('rounded-full', $enquiries, 'Enquiries badge pill should render when there are unread enquiries.');
    }
}
