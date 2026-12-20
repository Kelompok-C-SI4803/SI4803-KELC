<?php

namespace App\Http\Controllers;

use App\Models\ServiceArea;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the user's profile view.
     */
    public function edit(): View
    {
        $user = Auth::user();

        if ($user->isTherapist()) {
            $user->load('therapistProfile');
        }

        return view('profile.edit', [
            'user' => $user,
            // R1: pilihan wilayah untuk lokasi tersimpan pelanggan.
            'areas' => $user->isCustomer()
                ? ServiceArea::where('is_active', true)->orderBy('city')->orderBy('district')->get()
                : collect(),
        ]);
    }

    /**
     * Update the user's personal profile information and avatar.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            // R1: lokasi tersimpan pelanggan (diabaikan untuk peran lain).
            'saved_service_area_id' => ['nullable', 'integer', Rule::exists('service_areas', 'id')->where('is_active', true)],
            'saved_address' => ['nullable', 'string', 'min:10', 'max:500'],
            // PPLKELC-30: titik lokasi tersimpan dari peta OSM (opsional, tapi harus berpasangan dan valid).
            'saved_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:saved_longitude'],
            'saved_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:saved_latitude'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'avatar.image' => 'Berkas foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format gambar yang diperbolehkan: jpeg, png, jpg, webp.',
            'avatar.max' => 'Ukuran foto maksimal adalah 2MB.',
            'saved_service_area_id.exists' => 'Wilayah yang dipilih tidak tersedia.',
            'saved_address.min' => 'Alamat terlalu singkat (minimal 10 karakter).',
            'saved_latitude.numeric' => 'Koordinat lokasi tidak valid.',
            'saved_latitude.between' => 'Koordinat lokasi tidak valid (lintang harus antara -90 dan 90).',
            'saved_latitude.required_with' => 'Titik lokasi harus lengkap (lintang dan bujur).',
            'saved_longitude.numeric' => 'Koordinat lokasi tidak valid.',
            'saved_longitude.between' => 'Koordinat lokasi tidak valid (bujur harus antara -180 dan 180).',
            'saved_longitude.required_with' => 'Titik lokasi harus lengkap (lintang dan bujur).',
        ]);

        $avatarPath = $this->replaceAvatar($request, $user);

        $attributes = [
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'],
        ];

        if ($avatarPath !== null) {
            $attributes['avatar'] = $avatarPath;
        }

        if ($user->isCustomer()) {
            $attributes['saved_service_area_id'] = $validated['saved_service_area_id'] ?? null;
            $attributes['saved_address'] = $validated['saved_address'] ?? null;
            $attributes['saved_latitude'] = $validated['saved_latitude'] ?? null;
            $attributes['saved_longitude'] = $validated['saved_longitude'] ?? null;
        }

        $user->forceFill($attributes)->save();

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }

    private function replaceAvatar(Request $request, User $user): ?string
    {
        if (! $request->hasFile('avatar')) {
            return null;
        }

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        return $request->file('avatar')->store('avatars', 'public');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini yang Anda masukkan salah.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }
}
