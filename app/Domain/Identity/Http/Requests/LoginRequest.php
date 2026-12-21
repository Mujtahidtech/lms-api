<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Admins, centers, teachers and assistants sign in with email; students and guardians may use their code or mobile in `login`.
            'email' => ['required_without:login', 'nullable', 'email', 'max:255'],
            'login' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_id' => ['nullable', 'string', 'max:191'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
