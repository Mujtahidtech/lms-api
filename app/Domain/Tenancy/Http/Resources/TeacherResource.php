<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Resources;

use App\Domain\Tenancy\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Teacher */
final class TeacherResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'center_id' => $this->center_id,
            'is_independent' => $this->is_independent,
            'subject' => app()->getLocale() === 'en' ? ($this->subject_en ?: $this->subject) : $this->subject,
            'subject_ar' => $this->subject,
            'subject_en' => $this->subject_en,
            'student_device_limit' => $this->student_device_limit,
            'onboarding_completed_at' => $this->onboarding_completed_at?->toISOString(),
            'grade_levels' => $this->grade_levels ?? [],
            'approx_students_count' => $this->approx_students_count,
            'approved_at' => $this->approved_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'mobile' => $this->user->mobile,
                'email' => $this->user->email,
                'governorate' => $this->user->governorate,
                'status' => $this->user->status->value,
            ] : null),
            'center' => $this->whenLoaded('center', fn () => $this->center ? [
                'id' => $this->center->id,
                'name' => $this->center->name,
            ] : null),
            'students_count' => $this->whenCounted('students'),
        ];
    }
}
