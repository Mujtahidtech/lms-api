<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Requests;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'role' => ['nullable', 'string', Rule::in(UserRole::directoryValues())],
            'status' => ['nullable', 'string', Rule::in(array_map(fn (AccountStatus $s): string => $s->value, AccountStatus::cases()))],
            'trashed' => ['nullable', 'string', Rule::in(['only', 'with'])],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
