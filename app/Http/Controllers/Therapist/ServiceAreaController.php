<?php

namespace App\Http\Controllers\Therapist;

use App\Models\ServiceArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceAreaController extends TherapistPortalController
{
    public function edit(Request $request): View
    {
        $profile = $this->profile($request);

        return view('therapists.areas.edit', [
            'areas' => ServiceArea::where('is_active', true)->orderBy('district')->get(),
            'selected' => $profile->serviceAreas()->get()->keyBy('id'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);

        $request->validate([
            'areas' => ['nullable', 'array'],
            'areas.*.transport_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ], [
            'areas.*.transport_fee.numeric' => 'Biaya transportasi harus berupa angka.',
            'areas.*.transport_fee.min' => 'Biaya transportasi tidak boleh negatif.',
            'areas.*.transport_fee.max' => 'Biaya transportasi maksimal Rp 1.000.000.',
        ]);

        $validIds = ServiceArea::where('is_active', true)->pluck('id')->all();
        $sync = [];

        foreach ($request->input('areas', []) as $areaId => $row) {
            if (empty($row['enabled']) || ! in_array((int) $areaId, $validIds, true)) {
                continue;
            }
            $sync[(int) $areaId] = ['transport_fee' => $row['transport_fee'] ?? 0];
        }

        $profile->serviceAreas()->sync($sync);

        return redirect()->route('therapist.areas.edit')
            ->with('status', 'Wilayah layanan berhasil disimpan.');
    }
}
