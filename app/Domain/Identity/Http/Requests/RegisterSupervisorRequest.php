<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegisterSupervisorRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'mobile' => ['nullable', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/', Rule::unique('users', 'mobile')],
            'governorate_ar' => ['nullable', 'string', 'max:100'],
            'governorate_en' => ['nullable', 'string', 'max:100'],
            'locale' => ['nullable', Rule::in(['ar', 'en'])],
        ];
    }
}
