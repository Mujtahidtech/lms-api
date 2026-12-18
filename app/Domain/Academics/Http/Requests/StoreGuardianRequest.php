<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
