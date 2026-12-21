<?php

declare(strict_types=1);

namespace App\Domain\Academics\Http\Resources;

use App\Domain\Academics\Models\Student;
use App\Support\Bilingual;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Student */
final class StudentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'center_id' => $this->center_id,
            'teacher_id' => $this->teacher_id,
            'parent_mobile' => $this->parent_mobile,
            'sibling_group_code' => $this->sibling_group_code,
            'wallet_balance_cents' => $this->wallet_balance_cents,
            'groups' => $this->whenLoaded('groups', fn () => $this->groups->map(fn ($g) => ['id' => $g->id, 'name' => $g->toArray()['name']])),
            'created_at' => $this->created_at?->toISOString(),
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'slug' => $this->user->slug,
                'mobile' => $this->user->mobile,
                ...Bilingual::present($this->user, 'governorate'),
                'email' => $this->user->email,
                'status' => $this->user->status->value,
            ] : null),
            'center' => $this->whenLoaded('center', fn () => $this->center ? [
                'id' => $this->center->id,
                'name' => $this->center->name,
            ] : null),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher ? [
                'id' => $this->teacher->id,
                'name' => $this->teacher->user?->name,
                ...Bilingual::present($this->teacher, 'subject'),
            ] : null),
        ];
    }
}
