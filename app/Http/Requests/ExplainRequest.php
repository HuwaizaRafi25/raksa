<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExplainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'domain' => [
                'required',
                'string',
                Rule::in(['volcano', 'volcano_var', 'volcano_ven', 'volcano_vona', 'landslide', 'earthquake_magma', 'earthquake_bmkg', 'press_release']),
            ],
            'id' => ['required', 'string', 'max:100'],
            'audience' => ['nullable', 'string', Rule::in(['citizen', 'expert'])],
        ];
    }
}