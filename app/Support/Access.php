<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Team\Models\Assistant;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Single-database ownership rules. Every owned row carries center_id (nullable) and/or teacher_id.
 *
 *  supervisor → everything
 *  center     → rows where center_id = own center
 *  teacher    → rows where teacher_id = own teacher profile
 *  assistant  → rows of the owner (teacher or center) that created them, limited by permissions
 */
final class Access
{
    public const ASSISTANT_PERMISSIONS = [
        'attendance.take',
        'payments.collect',
        'exams.grade',
        'courses.manage',
        'students.manage',
        'groups.manage',
        'codes.manage',
        'comments.moderate',
        'chat.reply',
    ];

    public static function isStaff(User $user): bool
    {
        return in_array($user->role, [UserRole::Center, UserRole::Teacher, UserRole::Assistant], true);
    }

    public static function isStaffOrSupervisor(User $user): bool
    {
        return $user->isSupervisor() || self::isStaff($user);
    }

    public static function assistant(User $user): ?Assistant
    {
        if ($user->role !== UserRole::Assistant) {
            return null;
        }

        return $user->relationLoaded('assistant') ? $user->assistant : $user->assistant()->first();
    }

    /**
     * Returns the ownership root of a staff user: [center_id, teacher_id].
     * A teacher-level scope has teacher_id set; a center-level scope has only center_id.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function root(User $user): array
    {
        return match ($user->role) {
            UserRole::Center => [$user->center?->id, null],
            UserRole::Teacher => [$user->teacher?->center_id, $user->teacher?->id],
            UserRole::Assistant => (function () use ($user): array {
                $assistant = self::assistant($user);
                if (! $assistant || ! $assistant->is_active) {
                    return [null, null];
                }

                return [$assistant->center_id, $assistant->teacher_id];
            })(),
            default => [null, null],
        };
    }

    /**
     * Restrict a query to rows the user may manage.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public static function scope(Builder $query, User $user, string $centerColumn = 'center_id', string $teacherColumn = 'teacher_id'): Builder
    {
        if ($user->isSupervisor()) {
            return $query;
        }

        [$centerId, $teacherId] = self::root($user);

        if ($teacherId !== null) {
            return $query->where($teacherColumn, $teacherId);
        }

        if ($centerId !== null) {
            return $query->where($centerColumn, $centerId);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function hasPermission(User $user, ?string $permission): bool
    {
        if ($permission === null || $user->role !== UserRole::Assistant) {
            return true;
        }

        $assistant = self::assistant($user);

        return $assistant !== null
            && $assistant->is_active
            && in_array($permission, $assistant->permissions ?? [], true);
    }

    public static function canManage(User $user, ?string $centerId, ?string $teacherId, ?string $permission = null): bool
    {
        if ($user->isSupervisor()) {
            return true;
        }

        if (! self::isStaff($user) || ! self::hasPermission($user, $permission)) {
            return false;
        }

        [$rootCenter, $rootTeacher] = self::root($user);

        if ($rootTeacher !== null) {
            return $teacherId !== null && $teacherId === $rootTeacher;
        }

        return $rootCenter !== null && $centerId === $rootCenter;
    }

    public static function canManageModel(User $user, Model $model, ?string $permission = null): bool
    {
        return self::canManage(
            $user,
            $model->getAttribute('center_id'),
            $model->getAttribute('teacher_id'),
            $permission,
        );
    }

    public static function authorize(User $user, Model $model, ?string $permission = null): void
    {
        abort_unless(self::canManageModel($user, $model, $permission), 403, 'This action is unauthorized.');
    }

    public static function requireStaff(User $user, ?string $permission = null): void
    {
        abort_unless(
            $user->isSupervisor() || (self::isStaff($user) && self::hasPermission($user, $permission)),
            403,
            'This action is unauthorized.',
        );
    }

    /**
     * Resolve [center_id, teacher_id] for a new owned row.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function ownership(User $user, ?string $teacherId = null, bool $teacherRequired = true): array
    {
        [$rootCenter, $rootTeacher] = self::root($user);

        if ($rootTeacher !== null) {
            return [$rootCenter, $rootTeacher];
        }

        if ($teacherId !== null && $teacherId !== '') {
            $teacher = Teacher::query()->find($teacherId);
            if (! $teacher || (! $user->isSupervisor() && $teacher->center_id !== $rootCenter)) {
                throw ValidationException::withMessages(['teacher_id' => ['The selected teacher is not available.']]);
            }

            return [$teacher->center_id, $teacher->id];
        }

        if ($teacherRequired || $rootCenter === null) {
            throw ValidationException::withMessages(['teacher_id' => ['The teacher_id field is required.']]);
        }

        return [$rootCenter, null];
    }

    /**
     * The account that holds the subscription for this user: a Center or an independent Teacher.
     */
    public static function subscriber(User $user): Center|Teacher|null
    {
        [$centerId, $teacherId] = match ($user->role) {
            UserRole::Student => [$user->student?->center_id, $user->student?->teacher_id],
            default => self::root($user),
        };

        if ($centerId !== null) {
            return Center::query()->find($centerId);
        }

        return $teacherId !== null ? Teacher::query()->find($teacherId) : null;
    }

    public static function subscriberFor(?string $centerId, ?string $teacherId): Center|Teacher|null
    {
        if ($centerId !== null) {
            return Center::query()->find($centerId);
        }

        return $teacherId !== null ? Teacher::query()->find($teacherId) : null;
    }
}
