<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Http\Controllers;

use App\Domain\Academics\Models\Student;
use App\Domain\Assessments\Models\AssignmentSubmission;
use App\Domain\Assessments\Models\ExamAttempt;
use App\Domain\Commerce\Models\Payment;
use App\Domain\Engagement\Models\AttendanceRecord;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Services\CourseAccess;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class GuardianDashboardController
{
    public function __construct(private readonly CourseAccess $access) {}

    public function dashboard(Request $request): JsonResponse
    {
        $children = $this->children($request);
        if ($id = $request->query('student_id')) {
            $children = $children->where('id', $id)->values();
        }

        return ApiResponse::success([
            'children' => $children->map(fn (Student $s) => $this->summary($s))->values(),
            'unread_notifications' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function progress(Request $request, Student $student): JsonResponse
    {
        $this->ensureChild($request, $student);

        return ApiResponse::success([
            'student' => $this->basic($student),
            'courses' => $student->enrollments()->with('course:id,title_ar,title_en,teacher_id')->get()->map(fn ($e) => [
                'enrollment' => $e,
                'progress_percent' => $e->course ? $this->access->progressPercent($student, $e->course) : 0,
            ]),
        ]);
    }

    public function exams(Request $request, Student $student): JsonResponse
    {
        $this->ensureChild($request, $student);

        $page = ExamAttempt::query()->where('student_id', $student->id)->where('status', 'graded')
            ->with('exam:id,title_ar,title_en,pass_percent')
            ->latest('submitted_at')->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'attempts', fn (ExamAttempt $a) => $a->toArray() + [
            'percent' => $a->max_score > 0 ? round(($a->score ?? 0) * 100 / $a->max_score, 1) : null,
        ], [
            'assignments' => AssignmentSubmission::query()->where('student_id', $student->id)->whereNotNull('graded_at')
                ->with('assignment:id,title_ar,title_en,max_score')->latest('graded_at')->limit(20)->get(),
        ]);
    }

    public function attendance(Request $request, Student $student): JsonResponse
    {
        $this->ensureChild($request, $student);

        $query = AttendanceRecord::query()->where('student_id', $student->id)
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('date', '<=', $d));

        $page = (clone $query)->with(['group:id,name_ar,name_en', 'course:id,title_ar,title_en'])->latest('date')->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'records', null, [
            'summary' => (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function payments(Request $request, Student $student): JsonResponse
    {
        $this->ensureChild($request, $student);

        $page = Payment::query()->where('student_id', $student->id)->with('course:id,title_ar,title_en')->latest('paid_at')->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'payments', null, [
            'wallet_balance_cents' => $student->wallet_balance_cents,
            'total_paid_cents' => (int) Payment::query()->where('student_id', $student->id)->where('status', 'paid')->sum('amount_cents'),
        ]);
    }

    /** @return Collection<int, Student> */
    private function children(Request $request): Collection
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Guardian && $user->guardian, 403, 'Only guardians have a dashboard.');

        return $user->guardian->students()->with(['user', 'teacher.user', 'center'])->get();
    }

    private function ensureChild(Request $request, Student $student): void
    {
        abort_unless($this->children($request)->contains('id', $student->id), 403, 'This student is not linked to your account.');
    }

    /** @return array<string, mixed> */
    private function basic(Student $student): array
    {
        return [
            'id' => $student->id,
            'name' => $student->user?->name,
            'slug' => $student->user?->slug,
            'teacher' => $student->teacher?->user?->name,
            'center' => $student->center?->name,
        ];
    }

    /** @return array<string, mixed> */
    private function summary(Student $student): array
    {
        $since = now()->subDays(30)->toDateString();
        $attendance = AttendanceRecord::query()->where('student_id', $student->id)->whereDate('date', '>=', $since)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $lastAttempts = ExamAttempt::query()->where('student_id', $student->id)->where('status', 'graded')
            ->with('exam:id,title_ar,title_en')->latest('submitted_at')->limit(5)->get();

        return $this->basic($student) + [
            'wallet_balance_cents' => $student->wallet_balance_cents,
            'active_courses' => $student->enrollments()->where('status', 'active')->count(),
            'attendance_last_30_days' => $attendance,
            'average_exam_percent' => $lastAttempts->isEmpty() ? null : round($lastAttempts->avg(fn ($a) => $a->max_score > 0 ? $a->score * 100 / $a->max_score : 0), 1),
            'recent_exams' => $lastAttempts,
        ];
    }
}
