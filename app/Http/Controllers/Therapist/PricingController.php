<?php

namespace App\Http\Controllers\Therapist;

use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PricingController extends TherapistPortalController
{
    public function edit(Request $request): View
    {
        $profile = $this->profile($request);

        return view('therapists.pricing.edit', [
            'services' => Service::where('is_active', true)->orderBy('name')->get(),
            'offered' => $profile->services()->get()->keyBy('id'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $services = Service::where('is_active', true)->get()->keyBy('id');

        $rules = [];
        $messages = [];
        foreach ($services as $id => $service) {
            // Hanya layanan yang dicentang yang divalidasi.
            if (! $request->boolean("services.$id.offered")) {
                continue;
            }
            $min = (int) $service->base_price;
            $rules["services.$id.price"] = ['required', 'numeric', "min:$min", 'max:10000000'];
            $rules["services.$id.duration_minutes"] = ['required', Rule::in([60, 90, 120])];
            $messages["services.$id.price.required"] = "Tarif {$service->name} wajib diisi.";
            $messages["services.$id.price.numeric"] = "Tarif {$service->name} harus berupa angka.";
            $messages["services.$id.price.min"] = "Tarif {$service->name} tidak boleh di bawah Rp ".number_format($min, 0, ',', '.').'.';
            $messages["services.$id.duration_minutes.in"] = "Durasi {$service->name} harus 60, 90, atau 120 menit.";
        }
        $request->validate($rules, $messages);

        $sync = [];
        foreach ($services as $id => $service) {
            if (! $request->boolean("services.$id.offered")) {
                continue;
            }
            $sync[$id] = [
                'price' => $request->input("services.$id.price"),
                'duration_minutes' => (int) $request->input("services.$id.duration_minutes"),
                'is_offered' => true,
            ];
        }

        $profile->services()->sync($sync);

        return redirect()->route('therapist.pricing.edit')
            ->with('status', 'Layanan dan tarif berhasil disimpan.');
    }
}
