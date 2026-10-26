<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TherapistSearchRequest extends FormRequest
{
    public const SORTS = ['rating', 'price_asc', 'price_desc', 'experience'];

    public function authorize(): bool
    {
        // Hak akses ditangani middleware `role:customer` pada route.
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'services' => ['nullable', 'array', 'max:20'],
            'services.*' => ['integer', 'exists:services,id'],
            'district' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:100000000', 'gte:min_price'],
            'min_rating' => ['nullable', 'integer', 'between:1,5'],
            'available_only' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:'.implode(',', self::SORTS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'q' => 'kata kunci',
            'services' => 'jenis layanan',
            'services.*' => 'jenis layanan',
            'district' => 'wilayah',
            'min_price' => 'harga minimum',
            'max_price' => 'harga maksimum',
            'min_rating' => 'rating minimum',
            'available_only' => 'ketersediaan',
            'sort' => 'urutan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_price.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
            'min_rating.between' => 'Rating minimum harus antara 1 sampai 5.',
        ];
    }
}
