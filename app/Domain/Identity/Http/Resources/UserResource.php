<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Resources;

use App\Domain\Academics\Http\Resources\GuardianResource;
use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Domain\Tenancy\Http\Resources\CenterResource;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Models\User;
use App\Support\Bilingual;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'role' => $this->role->value,
            'status' => $this->status->value,
            'access' => match ($this->status) {
                AccountStatus::Active => EnsureAccountIsActive::FULL,
                AccountStatus::Pending => EnsureAccountIsActive::VIEW_ONLY,
                default => 'none',
            },
            ...Bilingual::present($this->resource, 'governorate'),
            'locale' => $this->locale,
            'center' => $this->whenLoaded('center', fn () => $this->center ? CenterResource::make($this->center) : null),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher ? TeacherResource::make($this->teacher) : null),
            'student' => $this->whenLoaded('student', fn () => $this->student ? StudentResource::make($this->student) : null),
            'assistant' => $this->whenLoaded('assistant', fn () => $this->assistant),
            'guardian' => $this->whenLoaded('guardian', fn () => $this->guardian ? GuardianResource::make($this->guardian) : null),
            'created_at' => $this->created_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }
}
