<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewPendingAccountAction
{
    public function approve(User $supervisor, User $target): User
    {
        $this->assertReviewable($target);

        return DB::transaction(function () use ($supervisor, $target): User {
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== AccountStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => ['Only pending accounts can be approved.'],
                ]);
            }

            $locked->update(['status' => AccountStatus::Active]);

            if ($locked->role === UserRole::Center && $locked->center) {
                $locked->center->update([
                    'approved_by' => $supervisor->id,
                    'approved_at' => now(),
                    'rejection_reason' => null,
                ]);
            } elseif ($locked->role === UserRole::Teacher && $locked->teacher) {
                $locked->teacher->update([
                    'approved_by' => $supervisor->id,
                    'approved_at' => now(),
                    'rejection_reason' => null,
                ]);
            }

            activity('platform')
                ->causedBy($supervisor)
                ->performedOn($locked)
                ->event('account.approved')
                ->log('Pending account approved by supervisor.');

            return $locked->fresh(['center', 'teacher']);
        });
    }

    public function reject(User $supervisor, User $target, ?string $reason = null): User
    {
        $this->assertReviewable($target);

        return DB::transaction(function () use ($supervisor, $target, $reason): User {
            $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== AccountStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => ['Only pending accounts can be rejected.'],
                ]);
            }

            $locked->update(['status' => AccountStatus::Rejected]);

            if ($locked->role === UserRole::Center && $locked->center) {
                $locked->center->update([
                    'approved_by' => $supervisor->id,
                    'approved_at' => null,
                    'rejection_reason' => $reason,
                ]);
            } elseif ($locked->role === UserRole::Teacher && $locked->teacher) {
                $locked->teacher->update([
                    'approved_by' => $supervisor->id,
                    'approved_at' => null,
                    'rejection_reason' => $reason,
                ]);
            }

            activity('platform')
                ->causedBy($supervisor)
                ->performedOn($locked)
                ->withProperties(['reason' => $reason])
                ->event('account.rejected')
                ->log('Pending account rejected by supervisor.');

            return $locked->fresh(['center', 'teacher']);
        });
    }

    private function assertReviewable(User $target): void
    {
        if ($target->role === UserRole::Center) {
            return;
        }

        if ($target->role === UserRole::Teacher && $target->teacher?->is_independent) {
            return;
        }

        throw ValidationException::withMessages([
            'user' => ['Only center and independent teacher accounts require review.'],
        ]);
    }
}
