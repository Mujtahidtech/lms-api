<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Resources;

use App\Domain\Academics\Models\Guardian;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Guardian */
final class GuardianResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'slug' => $this->user->slug,
                'status' => $this->user->status->value,
            ] : null),
            'students' => $this->whenLoaded('students', fn () => $this->students->map(fn ($s): array => [
                'id' => $s->id,
                'user_id' => $s->user_id,
                'name' => $s->user?->name,
                'slug' => $s->user?->slug,
            ])->values()),
        ];
    }
}
