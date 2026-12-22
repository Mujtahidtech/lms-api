<?php

declare(strict_types=1);

namespace App\Domain\Team\Http\Controllers;

use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Team\Models\Assistant;
use App\Models\User;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

final class AssistantController
{
    public function index(Request $request): JsonResponse
    {
        $actor = $this->owner($request);

        $page = Access::scope(Assistant::query(), $actor)
            ->with('user:id,name,mobile,email,status')
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'assistants');
    }

    public function store(Request $request, RoleProvisionerContract $roles): JsonResponse
    {
        $actor = $this->owner($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'min:10', 'max:20', 'regex:/^[0-9+]+$/', Rule::unique('users', 'mobile')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(Access::ASSISTANT_PERMISSIONS)],
            'teacher_id' => ['nullable', 'string'],
        ]);

        [$centerId, $teacherId] = Access::ownership($actor, $data['teacher_id'] ?? null, teacherRequired: false);

        $assistant = DB::transaction(function () use ($data, $actor, $roles, $centerId, $teacherId): Assistant {
            $user = User::create([
                'name' => trim($data['name']),
                'mobile' => isset($data['mobile']) ? trim($data['mobile']) : null,
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'role' => UserRole::Assistant,
                'status' => AccountStatus::Active,
            ]);
            $roles->assignRole($user, UserRole::Assistant);

            return Assistant::create([
                'user_id' => $user->id,
                'center_id' => $centerId,
                'teacher_id' => $teacherId,
                'permissions' => array_values(array_unique($data['permissions'])),
                'is_active' => true,
                'created_by' => $actor->id,
            ]);
        });

        Audit::log($actor, 'assistant.created', $assistant);

        return ApiResponse::success(['assistant' => $assistant->load('user:id,name,mobile,email,status')], [], 201);
    }

    public function show(Request $request, Assistant $assistant): JsonResponse
    {
        Access::authorize($this->owner($request), $assistant);

        return ApiResponse::success(['assistant' => $assistant->load('user:id,name,mobile,email,status')]);
    }

    public function update(Request $request, Assistant $assistant): JsonResponse
    {
        $actor = $this->owner($request);
        Access::authorize($actor, $assistant);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'password' => ['sometimes', 'string', 'min:8'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(Access::ASSISTANT_PERMISSIONS)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $assistant->update(array_intersect_key($data, array_flip(['permissions', 'is_active'])));
        $assistant->user->update(array_intersect_key($data, array_flip(['name', 'password'])));
        if (array_key_exists('is_active', $data)) {
            $assistant->user->update(['status' => $data['is_active'] ? AccountStatus::Active : AccountStatus::Suspended]);
            if (! $data['is_active']) {
                $assistant->user->tokens()->delete();
            }
        }

        Audit::log($actor, 'assistant.updated', $assistant, ['changes' => array_keys($data)]);

        return ApiResponse::success(['assistant' => $assistant->fresh('user:id,name,mobile,email,status')]);
    }

    public function destroy(Request $request, Assistant $assistant): JsonResponse
    {
        $actor = $this->owner($request);
        Access::authorize($actor, $assistant);

        $assistant->user->tokens()->delete();
        $assistant->user->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function logs(Request $request, Assistant $assistant): JsonResponse
    {
        Access::authorize($this->owner($request), $assistant);

        $page = Activity::query()
            ->where('causer_type', 'user')
            ->where('causer_id', $assistant->user_id)
            ->when($request->query('from'), fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($request->query('to'), fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'logs', fn (Activity $a) => [
            'id' => $a->id,
            'action' => $a->event,
            'target_type' => $a->subject_type,
            'target_id' => $a->subject_id,
            'details' => $a->properties,
            'created_at' => $a->created_at?->toISOString(),
        ]);
    }

    /** Only center owners, teachers and supervisors manage assistants (not other assistants). */
    private function owner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->isSupervisor() || in_array($user->role, [UserRole::Center, UserRole::Teacher], true), 403, 'This action is unauthorized.');

        return $user;
    }
}
