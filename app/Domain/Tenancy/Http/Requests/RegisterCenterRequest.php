<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegisterCenterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/', Rule::unique('users', 'mobile')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'governorate_ar' => ['nullable', 'string', 'max:100'],
            'governorate_en' => ['nullable', 'string', 'max:100'],
            'locale' => ['nullable', Rule::in(['ar', 'en'])],
            'approx_teachers_count' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'address_ar' => ['nullable', 'string', 'max:255'],
            'address_en' => ['nullable', 'string', 'max:255'],
        ];
    }
}
