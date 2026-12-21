<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer() ?? false;
    }

    public function rules(): array
    {
        return [
            'time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'service_area_id' => ['required', 'integer', 'exists:service_areas,id'],
            'service_address' => ['required', 'string', 'min:10', 'max:500'],
            // PPLKELC-30: titik lokasi dari peta, wajib dan dalam rentang koordinat yang valid.
            'service_latitude' => ['required', 'numeric', 'between:-90,90'],
            'service_longitude' => ['required', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'save_location' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Pilih layanan terlebih dahulu.',
            'service_area_id.required' => 'Pilih wilayah layanan terlebih dahulu.',
            'service_address.required' => 'Alamat lengkap wajib diisi.',
            'service_address.min' => 'Alamat terlalu singkat (minimal 10 karakter).',
            'service_latitude.required' => 'Pilih titik lokasi di peta (klik peta, cari alamat, atau gunakan lokasi saya).',
            'service_latitude.numeric' => 'Koordinat lokasi tidak valid.',
            'service_latitude.between' => 'Koordinat lokasi tidak valid (lintang harus antara -90 dan 90).',
            'service_longitude.required' => 'Pilih titik lokasi di peta (klik peta, cari alamat, atau gunakan lokasi saya).',
            'service_longitude.numeric' => 'Koordinat lokasi tidak valid.',
            'service_longitude.between' => 'Koordinat lokasi tidak valid (bujur harus antara -180 dan 180).',
        ];
    }
}
