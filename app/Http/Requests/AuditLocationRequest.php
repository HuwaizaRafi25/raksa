<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Kesepakatan Tim #1: terima `lon` maupun alias `lng`
        if ($this->input('lon') === null && $this->input('lng') !== null) {
            $this->merge([
                'lon' => $this->input('lng'),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Kesepakatan Baru #1: lat & lon opsional jika adm4 dikirim (Android cari desa langsung)
            'adm4' => ['nullable', 'string', 'regex:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/'],
            'lat' => ['required_without:adm4', 'nullable', 'numeric', 'between:-11.5,6.5'],
            'lon' => ['required_without:adm4', 'nullable', 'numeric', 'between:94.5,141.5'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lat.required_without' => 'Parameter lat wajib diisi apabila kode desa (adm4) tidak disertakan.',
            'lon.required_without' => 'Parameter lon (atau lng) wajib diisi apabila kode desa (adm4) tidak disertakan.',
            'lat.between' => 'Koordinat lintang (lat) harus berada di wilayah Indonesia (-11.5 sampai 6.5).',
            'lon.between' => 'Koordinat bujur (lon) harus berada di wilayah Indonesia (94.5 sampai 141.5).',
            'adm4.regex' => 'Format kode desa Kemendagri (adm4) tidak valid (contoh: 34.04.17.2004).',
        ];
    }
}