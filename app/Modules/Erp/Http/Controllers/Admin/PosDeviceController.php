<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Location;
use App\Models\PosDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosDeviceController extends BaseController
{
    public function index(Request $request)
    {
        $query = PosDevice::with(['location', 'company'])
            ->orderBy('name');

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $devices = $query->paginate(25)->withQueryString();
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $statuses = ['idle', 'active', 'maintenance', 'offline'];

        return view('admin.erp.pos.devices.index', compact('devices', 'locations', 'companies', 'statuses'));
    }

    public function create()
    {
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.pos.devices.create', compact('locations', 'companies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'location_id' => 'required|exists:locations,_id',
            'name' => 'required|string|max:100',
            'device_code' => 'required|string|max:50|unique:pos_devices,device_code',
            'ip_address' => 'nullable|ip',
            'mac_address' => 'nullable|string|max:17',
            'status' => 'required|in:idle,active,maintenance,offline',
            'is_active' => 'boolean',
            'config' => 'nullable|json',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['last_sync_at'] = now();

        DB::beginTransaction();
        try {
            $device = PosDevice::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.pos.devices.show', $device)
                ->with('success', 'POS Device created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create POS Device: '.$e->getMessage());
        }
    }

    public function show(PosDevice $device)
    {
        $device->load(['location', 'company', 'shifts' => function ($q) {
            $q->orderByDesc('opened_at')->limit(10);
        }]);

        return view('admin.erp.pos.devices.show', compact('device'));
    }

    public function edit(PosDevice $device)
    {
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.pos.devices.edit', compact('device', 'locations', 'companies'));
    }

    public function update(Request $request, PosDevice $device)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'location_id' => 'required|exists:locations,_id',
            'name' => 'required|string|max:100',
            'device_code' => 'required|string|max:50|unique:pos_devices,device_code,'.$device->_id.',_id',
            'ip_address' => 'nullable|ip',
            'mac_address' => 'nullable|string|max:17',
            'status' => 'required|in:idle,active,maintenance,offline',
            'is_active' => 'boolean',
            'config' => 'nullable|json',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;

        DB::beginTransaction();
        try {
            $device->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.pos.devices.show', $device)
                ->with('success', 'POS Device updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update POS Device: '.$e->getMessage());
        }
    }

    public function destroy(PosDevice $device)
    {
        if ($device->shifts()->exists() || $device->transactions()->exists()) {
            return back()->with('error', 'Cannot delete device with existing shifts or transactions.');
        }

        $device->delete();

        return redirect()->route('admin.erp.pos.devices.index')
            ->with('success', 'POS Device deleted successfully.');
    }

    public function toggleStatus(Request $request, PosDevice $device)
    {
        $device->update(['is_active' => ! $device->is_active]);

        return back()->with('success', 'POS Device status updated.');
    }

    public function sync(Request $request, PosDevice $device)
    {
        $device->update(['last_sync_at' => now()]);

        return back()->with('success', 'POS Device synced successfully.');
    }
}
