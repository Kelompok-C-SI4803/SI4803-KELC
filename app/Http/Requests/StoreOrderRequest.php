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
        ];
    }
}
