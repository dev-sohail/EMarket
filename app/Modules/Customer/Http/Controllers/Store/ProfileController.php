<?php

namespace App\Modules\Customer\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\UpdateProfileRequest;
use App\Modules\Content\Contracts\MediaLibraryServiceInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    public function __construct(protected MediaLibraryServiceInterface $library) {}

    public function edit()
    {
        $customer = auth()->user()->customer;

        return view('customer.profile.edit', compact('customer'));
    }

    public function update(UpdateProfileRequest $request)
    {
        try {
            $customer = auth()->user()->customer;
            $user = $customer->user;

            $data = $request->validated();

            $oldAvatar = $customer->avatar;

            if ($request->hasFile('avatar')) {
                $data['avatar'] = $this->library->store($request->file('avatar'), 'image', compress: true)->path;
            }

            $user->update([
                'name' => $data['first_name'].' '.$data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'avatar' => $data['avatar'] ?? null,
            ]);

            $customer->update([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            if ($oldAvatar && ($data['avatar'] ?? null) !== $oldAvatar) {
                $this->library->deleteIfUnreferenced($oldAvatar);
            }

            return redirect()->route('customer.profile')
                ->with('success', 'Profile updated successfully.');
        } catch (QueryException $e) {
            Log::error('Profile update failed: '.$e->getMessage(), ['exception' => $e]);

            return back()->withInput()
                ->with('error', 'Failed to update profile due to a system error. Please try again.');
        }
    }
}
