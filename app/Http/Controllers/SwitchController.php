<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Assessments\Models\Assignment;
use App\Domain\Assessments\Models\QuestionBank;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Chapter;
use App\Domain\Learning\Models\Lesson;
use App\Domain\Learning\Models\Unit;
use App\Domain\Subscriptions\Models\Plan;
use App\Domain\Team\Models\Assistant;
use App\Domain\Team\Models\Group;
use App\Models\User;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One on/off switch for everything that can be paused without deleting it:
 *   POST /{type}/{id}/disable  → is_active = false (hidden from students, kept for the owner)
 *   POST /{type}/{id}/enable   → is_active = true
 */
final class SwitchController
{
    /** @var array<string, class-string<Model>> */
    public const TYPES = [
        'plans' => Plan::class,
        'groups' => Group::class,
        'units' => Unit::class,
        'chapters' => Chapter::class,
        'lessons' => Lesson::class,
        'question-banks' => QuestionBank::class,
        'assignments' => Assignment::class,
        'assistants' => Assistant::class,
    ];

    public function enable(Request $request, string $type, string $id): JsonResponse
    {
        return $this->set($request, $type, $id, true);
    }

    public function disable(Request $request, string $type, string $id): JsonResponse
    {
        return $this->set($request, $type, $id, false);
    }

    private function set(Request $request, string $type, string $id, bool $active): JsonResponse
    {
        $class = self::TYPES[$type] ?? null;
        abort_if($class === null, 404, 'Resource not found.');

        $model = $class::query()->findOrFail($id);
        $user = $request->user();
        $this->authorize($user, $type, $model);

        $model->update(['is_active' => $active]);
        Audit::log($user, str_replace('-', '_', $type).($active ? '.enabled' : '.disabled'), $model);

        return ApiResponse::success([
            'type' => $type,
            'id' => $model->getKey(),
            'is_active' => $active,
        ]);
    }

    private function authorize(User $user, string $type, Model $model): void
    {
        match ($type) {
            'plans' => abort_unless($user->isSupervisor(), 403, 'This action is unauthorized.'),
            'groups' => Access::authorize($user, $model, 'groups.manage'),
            'units', 'chapters', 'lessons' => Access::authorize($user, $model->getRelationValue('course'), 'courses.manage'),
            'assignments' => Access::authorize($user, $model, 'courses.manage'),
            'question-banks' => Access::authorize($user, $model, 'exams.grade'),
            'assistants' => abort_unless(
                $user->role !== UserRole::Assistant && Access::canManageModel($user, $model),
                403,
                'This action is unauthorized.',
            ),
            default => abort(404, 'Resource not found.'),
        };
    }
}
