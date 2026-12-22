<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreCenterTeacherRequest extends FormRequest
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
            'subject_ar' => ['nullable', 'string', 'max:120'],
            'subject_en' => ['nullable', 'string', 'max:120'],
            'grade_levels_ar' => ['nullable', 'array', 'max:50'],
            'grade_levels_ar.*' => ['string', 'max:100'],
            'grade_levels_en' => ['nullable', 'array', 'max:50'],
            'grade_levels_en.*' => ['string', 'max:100'],
        ];
    }
}
