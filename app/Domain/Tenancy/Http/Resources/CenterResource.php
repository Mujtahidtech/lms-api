<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Resources;

use App\Domain\Tenancy\Models\Center;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Center */
final class CenterResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => app()->getLocale() === 'en' ? ($this->name_en ?: $this->name) : $this->name,
            'name_ar' => $this->name,
            'name_en' => $this->name_en,
            'address' => $this->address,
            'address_ar' => $this->address,
            'address_en' => $this->address_en,
            'grade_levels' => $this->grade_levels ?? [],
            'student_device_limit' => $this->student_device_limit,
            'onboarding_completed_at' => $this->onboarding_completed_at?->toISOString(),
            'approx_teachers_count' => $this->approx_teachers_count,
            'approved_at' => $this->approved_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'owner' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'mobile' => $this->user->mobile,
                'email' => $this->user->email,
                'governorate' => $this->user->governorate,
                'status' => $this->user->status->value,
            ] : null),
            'teachers_count' => $this->whenCounted('teachers'),
            'students_count' => $this->whenCounted('students'),
        ];
    }
}
