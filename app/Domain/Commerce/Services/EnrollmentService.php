<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Services;

use App\Domain\Academics\Models\Student;
use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Commerce\Models\Payment;
use App\Domain\Learning\Models\Course;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EnrollmentService
{
    /**
     * Enroll (or extend) a student. An active enrollment is extended from its current end date.
     */
    public function enroll(Course $course, Student $student, string $source, ?CarbonInterface $expiresAt = null, ?User $actor = null, ?string $paymentId = null, ?int $durationDays = null): Enrollment
    {
        $this->assertSameOwner($course, $student);

        return DB::transaction(function () use ($course, $student, $source, $expiresAt, $actor, $paymentId, $durationDays): Enrollment {
            $existing = Enrollment::query()
                ->where('course_id', $course->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            $base = $existing?->isActive() && $existing->expires_at ? $existing->expires_at->copy() : now();
            $expires = $expiresAt ?? $this->defaultExpiry($course, $base, $durationDays);

            if ($existing && $existing->isActive() && $existing->expires_at === null) {
                $expires = null; // lifetime access stays lifetime
            }

            $attributes = [
                'source' => $source,
                'status' => 'active',
                'starts_at' => $existing?->isActive() ? $existing->starts_at : now(),
                'expires_at' => $expires,
                'payment_id' => $paymentId ?? $existing?->payment_id,
                'created_by' => $actor->id ?? $existing->created_by ?? null,
                'expiring_notified_at' => null,
            ];

            if ($existing) {
                $existing->update($attributes);

                return $existing->fresh();
            }

            return Enrollment::create($attributes + ['course_id' => $course->id, 'student_id' => $student->id]);
        });
    }

    public function cancel(Enrollment $enrollment): Enrollment
    {
        $enrollment->update(['status' => 'cancelled']);

        return $enrollment->fresh();
    }

    /**
     * @return array{price_cents: int, discount_cents: int, total_cents: int, sibling_discount_applied: bool}
     */
    public function quote(Course $course, Student $student, bool $applySibling = true): array
    {
        $price = (int) $course->price_cents;
        $discount = 0;
        $applied = false;

        if ($applySibling && $course->allow_sibling_discount && $course->sibling_discount_percent > 0 && $student->sibling_group_code) {
            $siblingEnrolled = Enrollment::query()
                ->where('course_id', $course->id)
                ->where('status', 'active')
                ->whereHas('student', fn ($q) => $q->where('sibling_group_code', $student->sibling_group_code)->where('id', '!=', $student->id))
                ->exists();

            if ($siblingEnrolled) {
                $discount = (int) round($price * $course->sibling_discount_percent / 100);
                $applied = true;
            }
        }

        return [
            'price_cents' => $price,
            'discount_cents' => $discount,
            'total_cents' => max($price - $discount, 0),
            'sibling_discount_applied' => $applied,
        ];
    }

    public function recordPayment(Course $course, Student $student, int $amount, int $discount, string $method, ?User $receiver = null, ?string $notes = null): Payment
    {
        return Payment::create([
            'number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'center_id' => $course->center_id,
            'teacher_id' => $course->teacher_id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount_cents' => $amount,
            'discount_cents' => $discount,
            'method' => $method,
            'status' => 'paid',
            'received_by' => $receiver?->id,
            'notes' => $notes,
            'paid_at' => now(),
        ]);
    }

    public function assertSameOwner(Course $course, Student $student): void
    {
        $same = $course->teacher_id === $student->teacher_id
            || ($course->center_id !== null && $course->center_id === $student->center_id);

        if (! $same) {
            throw ValidationException::withMessages(['student_id' => ['The student does not belong to this course owner.']]);
        }
    }

    private function defaultExpiry(Course $course, CarbonInterface $base, ?int $durationDays): ?CarbonInterface
    {
        if ($durationDays !== null && $durationDays > 0) {
            return $base->copy()->addDays($durationDays);
        }

        if ($course->access_days) {
            return $base->copy()->addDays($course->access_days);
        }

        return $course->pricing_type === 'monthly' ? $base->copy()->addDays(30) : null;
    }
}
