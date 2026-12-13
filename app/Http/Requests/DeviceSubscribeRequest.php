<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceSubscribeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'device_uuid' => ['required', 'uuid'],
            'platform' => ['nullable', 'string', Rule::in(['android', 'web'])],
            'wants_token' => ['nullable', 'boolean'],
            'watch_points' => ['required', 'array', 'min:1', 'max:5'],
            'watch_points.*.slot' => ['required', 'integer', 'between:1,5'],
            'watch_points.*.lat' => ['required', 'numeric', 'between:-11.5,6.5'],
            'watch_points.*.lon' => ['required', 'numeric', 'between:94.5,141.5'],
            // Diterima supaya aplikasi versi lama tetap bisa mendaftar; nilainya tidak lagi dipakai.
            'min_quake_mag' => ['nullable', 'numeric', 'between:3.0,9.0'],
            'alert_rain_slope_min' => ['nullable', 'integer', 'between:3,5'],
            'accepts_drills' => ['nullable', 'boolean'],
        ];
    }
}