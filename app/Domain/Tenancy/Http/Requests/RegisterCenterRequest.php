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
            'mobile' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/', Rule::unique('users', 'mobile')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'center_name' => ['required', 'string', 'max:255'],
            'approx_teachers_count' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }
}
