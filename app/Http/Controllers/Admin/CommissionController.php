<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommissionRequest;
use App\Models\PlatformSetting;
use App\Support\AuditTrail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CommissionController extends Controller
{
    private const KEY = 'platform_commission_percent';

    public function edit(): View
    {
        return view('admin.commission', [
            'commission' => PlatformSetting::get(self::KEY, '10'),
            // Pengaturan lain (DP, pembatalan, dll) ditampilkan hanya-baca; milik PBI lain
            'others' => PlatformSetting::where('key', '!=', self::KEY)->orderBy('key')->get(),
        ]);
    }

    public function update(CommissionRequest $request): RedirectResponse
    {
        $new = $this->normalize($request->validated('platform_commission_percent'));
        $old = PlatformSetting::get(self::KEY);

        if ($old !== null && (float) $old === (float) $new) {
            return back()->with('status', 'Tidak ada perubahan: besaran komisi masih sama.');
        }

        // Jangan pakai PlatformSetting::set() tanpa deskripsi: deskripsi lama akan terhapus (jadi null).
        $setting = PlatformSetting::updateOrCreate(['key' => self::KEY], ['value' => $new]);

        AuditTrail::record(
            'commission.updated',
            'platform_setting',
            $setting->id,
            [self::KEY => $old],
            [self::KEY => $new],
        );

        return back()->with('status', "Komisi platform berhasil diubah menjadi {$new}%.");
    }

    /** 12.50 -> "12.5", 10.00 -> "10" */
    private function normalize(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}
