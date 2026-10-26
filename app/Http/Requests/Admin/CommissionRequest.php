<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CommissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Batas 0-50% supaya salah ketik (misal 100) tidak menghabiskan pendapatan terapis
            'platform_commission_percent' => ['required', 'numeric', 'between:0,50'],
        ];
    }

    public function attributes(): array
    {
        return ['platform_commission_percent' => 'komisi platform'];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'numeric' => 'Kolom :attribute harus berupa angka.',
            'between' => 'Kolom :attribute harus di antara :min% dan :max%.',
        ];
    }
}
