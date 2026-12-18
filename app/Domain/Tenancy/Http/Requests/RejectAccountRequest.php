<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RejectAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
