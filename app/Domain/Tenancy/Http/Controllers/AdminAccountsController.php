<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Http\Controllers;

use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Identity\Http\Resources\UserResource;
use App\Domain\Subscriptions\Models\Plan;
use App\Domain\Subscriptions\Services\SubscriptionService;
use App\Domain\Tenancy\Actions\ReviewPendingAccountAction;
use App\Domain\Tenancy\Http\Requests\ListUsersRequest;
use App\Domain\Tenancy\Http\Requests\RejectAccountRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdminAccountsController
{
    public function pending(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $role = $request->query('role');

        $query = User::query()
            ->where('status', AccountStatus::Pending)
            ->whereIn('role', [UserRole::Center->value, UserRole::Teacher->value])
            ->with(['center', 'teacher']);

        if (is_string($role) && in_array($role, [UserRole::Center->value, UserRole::Teacher->value], true)) {
            $query->where('role', $role);
        }

        $accounts = $query->latest()->paginate($perPage);

        return ApiResponse::success([
            'accounts' => UserResource::collection($accounts->items()),
        ], [
            'total' => $accounts->total(),
            'current_page' => $accounts->currentPage(),
            'last_page' => $accounts->lastPage(),
        ]);
    }

    public function approve(Request $request, User $user, ReviewPendingAccountAction $action, SubscriptionService $subscriptions): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['nullable', 'string', Rule::exists('plans', 'id')->whereNull('deleted_at')],
            'price_key' => ['nullable', 'string'],
            'trial_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $approved = $action->approve($request->user(), $user);

        $subscription = null;
        if (! empty($data['plan_id'])) {
            $subscriber = $approved->role === UserRole::Center ? $approved->center : $approved->teacher;
            if ($subscriber) {
                $subscription = $subscriptions->grant(
                    $subscriber,
                    Plan::query()->findOrFail($data['plan_id']),
                    $data['price_key'] ?? null,
                    $data['trial_days'] ?? null,
                    $request->user(),
                )->load('plan');
            }
        }

        return ApiResponse::success([
            'user' => UserResource::make($approved),
            'subscription' => $subscription,
        ]);
    }

    public function reject(RejectAccountRequest $request, User $user, ReviewPendingAccountAction $action): JsonResponse
    {
        /** @var array{reason?: ?string} $validated */
        $validated = $request->validated();
        $rejected = $action->reject($request->user(), $user, $validated['reason'] ?? null);

        return ApiResponse::success([
            'user' => UserResource::make($rejected),
        ]);
    }

    public function users(ListUsersRequest $request): JsonResponse
    {
        /** @var array{role?: ?string, status?: ?string, search?: ?string, per_page?: ?int} $validated */
        $validated = $request->validated();
        $perPage = $validated['per_page'] ?? 20;

        $query = User::query()
            ->whereIn('role', UserRole::directoryValues())
            ->with(['center', 'teacher.center', 'student.center', 'student.teacher.user', 'guardian.students.user']);

        if (! empty($validated['role'])) {
            $query->where('role', $validated['role']);
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['search'])) {
            $term = trim($validated['search']);
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        $users = $query->latest()->paginate($perPage);

        return ApiResponse::success([
            'users' => UserResource::collection($users->items()),
        ], [
            'total' => $users->total(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
        ]);
    }
}
