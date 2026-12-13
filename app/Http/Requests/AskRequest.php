<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:3', 'max:500'],
            'context' => ['nullable', 'array:volcano,topic'],
            'context.volcano' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{2,10}$/'],
            'context.topic' => ['nullable', 'string', 'in:letusan,gempa,tsunami,gerakan-tanah'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'question.required' => 'Pertanyaan wajib diisi.',
            'question.min' => 'Pertanyaan terlalu pendek.',
            'question.max' => 'Pertanyaan paling panjang 500 huruf.',
        ];
    }
}
