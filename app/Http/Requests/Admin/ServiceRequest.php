<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Akses sudah dijaga middleware EnsureAdmin di routes/admin.php
        return true;
    }

    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('services', 'name')->ignore($service?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'default_duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'icon' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama layanan',
            'description' => 'deskripsi',
            'default_duration_minutes' => 'durasi standar',
            'base_price' => 'harga acuan',
            'icon' => 'ikon',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
            'numeric' => 'Kolom :attribute harus berupa angka.',
            'max' => 'Kolom :attribute terlalu besar atau panjang (maksimum :max).',
            'min' => 'Kolom :attribute minimal :min.',
            'name.unique' => 'Nama layanan ini sudah ada di katalog.',
        ];
    }
}
