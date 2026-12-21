<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Requests;

use App\Domain\Identity\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->where('role', UserRole::Student->value)],
            'mobile' => ['nullable', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/', Rule::unique('users', 'mobile')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'parent_mobile' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/'],
            'teacher_id' => ['nullable', 'string'],
            'center_id' => ['nullable', 'string'],
            'group_id' => ['nullable', 'string', 'exists:groups,id'],
            'sibling_group_code' => ['nullable', 'string', 'max:50'],
        ];
    }
}
