<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegisterIndependentTeacherRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('subject') && $this->filled('subject_ar')) {
            $this->merge(['subject' => $this->input('subject_ar')]);
        }
    }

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
            'subject' => ['required', 'string', 'max:120'],
            'subject_en' => ['nullable', 'string', 'max:120'],
            'grade_levels' => ['nullable', 'array'],
            'grade_levels.*' => ['string', 'max:50'],
            'approx_students_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
