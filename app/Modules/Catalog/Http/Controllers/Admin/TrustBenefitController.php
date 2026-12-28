<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TrustBenefit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrustBenefitController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');

        $trustBenefits = TrustBenefit::query()
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('sort_order')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => TrustBenefit::count(),
            'active' => TrustBenefit::where('is_active', true)->count(),
            'inactive' => TrustBenefit::where('is_active', false)->count(),
        ];

        return view('admin.trust-benefits.index', compact('trustBenefits', 'stats'));
    }

    public function create()
    {
        $icons = [
            'fa-solid fa-shield-check' => 'Shield Check',
            'fa-solid fa-truck-fast' => 'Truck Fast',
            'fa-solid fa-rotate-left' => 'Rotate Left (Returns)',
            'fa-solid fa-lock' => 'Lock (Secure)',
            'fa-solid fa-headset' => 'Headset (Support)',
            'fa-solid fa-credit-card' => 'Credit Card',
            'fa-solid fa-box-open' => 'Box Open',
            'fa-solid fa-tag' => 'Tag',
            'fa-solid fa-gift' => 'Gift',
            'fa-solid fa-star' => 'Star',
            'fa-solid fa-check-circle' => 'Check Circle',
            'fa-solid fa-badge-check' => 'Badge Check',
        ];

        return view('admin.trust-benefits.create', compact('icons'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'icon' => 'required|string|max:100',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $data = $request->only(['icon', 'title', 'description', 'is_active', 'sort_order']);
        $data['_id'] = (string) Str::uuid();

        TrustBenefit::create($data);

        return redirect()->route('admin.trust-benefits.index')
            ->with('success', 'Trust benefit created successfully.');
    }

    public function edit(TrustBenefit $trustBenefit)
    {
        $icons = [
            'fa-solid fa-shield-check' => 'Shield Check',
            'fa-solid fa-truck-fast' => 'Truck Fast',
            'fa-solid fa-rotate-left' => 'Rotate Left (Returns)',
            'fa-solid fa-lock' => 'Lock (Secure)',
            'fa-solid fa-headset' => 'Headset (Support)',
            'fa-solid fa-credit-card' => 'Credit Card',
            'fa-solid fa-box-open' => 'Box Open',
            'fa-solid fa-tag' => 'Tag',
            'fa-solid fa-gift' => 'Gift',
            'fa-solid fa-star' => 'Star',
            'fa-solid fa-check-circle' => 'Check Circle',
            'fa-solid fa-badge-check' => 'Badge Check',
        ];

        return view('admin.trust-benefits.edit', compact('trustBenefit', 'icons'));
    }

    public function update(Request $request, TrustBenefit $trustBenefit)
    {
        $request->validate([
            'icon' => 'required|string|max:100',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $trustBenefit->update($request->only(['icon', 'title', 'description', 'is_active', 'sort_order']));

        return redirect()->route('admin.trust-benefits.index')
            ->with('success', 'Trust benefit updated successfully.');
    }

    public function destroy(TrustBenefit $trustBenefit)
    {
        $trustBenefit->delete();

        return redirect()->route('admin.trust-benefits.index')
            ->with('success', 'Trust benefit deleted successfully.');
    }

    public function toggleStatus(TrustBenefit $trustBenefit)
    {
        $trustBenefit->update(['is_active' => ! $trustBenefit->is_active]);

        return redirect()->route('admin.trust-benefits.index')
            ->with('success', 'Trust benefit status updated.');
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*._id' => 'required|string|exists:trust_benefits,_id',
            'items.*.sort_order' => 'required|integer|min:0',
        ]);

        foreach ($request->input('items') as $item) {
            TrustBenefit::where('_id', $item['_id'])->update(['sort_order' => $item['sort_order']]);
        }

        return response()->json(['success' => true]);
    }

    public function settings()
    {
        $settings = [
            'trust_section_enabled' => setting('trust_section_enabled', '0'),
        ];

        return view('admin.trust-benefits.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'trust_section_enabled' => 'nullable|boolean',
        ]);

        Setting::put('trust_section_enabled', $request->boolean('trust_section_enabled') ? '1' : '0', 'homepage');
        setting_forget();

        return redirect()->route('admin.trust-benefits.settings')
            ->with('success', 'Trust section settings saved successfully.');
    }
}
