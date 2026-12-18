<?php

declare(strict_types=1);

namespace App\Domain\Identity\Http\Resources;

use App\Domain\Academics\Http\Resources\GuardianResource;
use App\Domain\Academics\Http\Resources\StudentResource;
use App\Domain\Tenancy\Http\Resources\CenterResource;
use App\Domain\Tenancy\Http\Resources\TeacherResource;
use App\Models\User;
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
            'governorate' => $this->governorate,
            'center' => $this->whenLoaded('center', fn () => $this->center ? CenterResource::make($this->center) : null),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher ? TeacherResource::make($this->teacher) : null),
            'student' => $this->whenLoaded('student', fn () => $this->student ? StudentResource::make($this->student) : null),
            'guardian' => $this->whenLoaded('guardian', fn () => $this->guardian ? GuardianResource::make($this->guardian) : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
