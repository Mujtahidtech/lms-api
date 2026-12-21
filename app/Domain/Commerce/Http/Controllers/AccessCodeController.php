<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Http\Controllers;

use App\Domain\Commerce\Models\AccessCode;
use App\Domain\Commerce\Services\EnrollmentService;
use App\Domain\Commerce\Services\WalletService;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use App\Support\Spreadsheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class AccessCodeController
{
    public function generate(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'codes.manage');

        $data = $request->validate([
            'target_type' => ['required', Rule::in(['course', 'wallet'])],
            'count' => ['required', 'integer', 'min:1', 'max:1000'],
            'course_id' => ['required_if:target_type,course', 'nullable', 'string', 'exists:courses,id'],
            'amount_cents' => ['required_if:target_type,wallet', 'nullable', 'integer', 'min:1'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'teacher_id' => ['nullable', 'string'],
        ]);

        if ($data['target_type'] === 'course') {
            $course = Course::query()->findOrFail($data['course_id']);
            Access::authorize($user, $course, 'codes.manage');
            [$centerId, $teacherId] = [$course->center_id, $course->teacher_id];
        } else {
            [$centerId, $teacherId] = Access::ownership($user, $data['teacher_id'] ?? null, teacherRequired: false);
        }

        $batch = 'B'.now()->format('ymd').Str::upper(Str::random(5));
        $codes = DB::transaction(function () use ($data, $batch, $centerId, $teacherId, $user): array {
            $rows = [];
            for ($i = 0; $i < $data['count']; $i++) {
                $rows[] = AccessCode::create([
                    'center_id' => $centerId,
                    'teacher_id' => $teacherId,
                    'batch_code' => $batch,
                    'code' => $this->uniqueCode(),
                    'target_type' => $data['target_type'],
                    'course_id' => $data['target_type'] === 'course' ? $data['course_id'] : null,
                    'amount_cents' => $data['target_type'] === 'wallet' ? $data['amount_cents'] : null,
                    'duration_days' => $data['duration_days'] ?? null,
                    'max_uses' => $data['max_uses'] ?? 1,
                    'expires_at' => $data['expires_at'] ?? null,
                    'status' => 'active',
                    'created_by' => $user->id,
                ]);
            }

            return $rows;
        });

        Audit::log($user, 'access_codes.generated', null, ['batch_code' => $batch, 'count' => count($codes)]);

        return ApiResponse::success(['batch_code' => $batch, 'codes' => $codes], [], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'codes.manage');

        $page = Access::scope(AccessCode::query(), $user)
            ->with('course:id,title_ar,title_en')
            ->when($request->query('batch_code'), fn ($q, $b) => $q->where('batch_code', $b))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('course_id'), fn ($q, $c) => $q->where('course_id', $c))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'codes');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'codes.manage');
        $request->validate(['batch_code' => ['required', 'string']]);

        $codes = Access::scope(AccessCode::query(), $user)->where('batch_code', $request->query('batch_code'))->with('course')->get();

        return Spreadsheet::download(
            'codes-'.$request->query('batch_code'),
            (string) $request->query('format', 'csv'),
            ['code', 'target_type', 'course', 'amount_cents', 'duration_days', 'max_uses', 'used_count', 'expires_at', 'status'],
            $codes->map(fn (AccessCode $c) => [$c->code, $c->target_type, $c->course?->title_ar, $c->amount_cents, $c->duration_days, $c->max_uses, $c->used_count, $c->expires_at?->toDateTimeString(), $c->status]),
        );
    }

    public function disable(Request $request, AccessCode $code): JsonResponse
    {
        Access::authorize($request->user(), $code, 'codes.manage');
        $code->update(['status' => 'disabled']);

        return ApiResponse::success(['code' => $code->fresh()]);
    }

    public function enable(Request $request, AccessCode $code): JsonResponse
    {
        Access::authorize($request->user(), $code, 'codes.manage');
        abort_if($code->used_count >= $code->max_uses, 409, 'This code was already used up.');
        $code->update(['status' => 'active']);

        return ApiResponse::success(['code' => $code->fresh()]);
    }

    /** Delete a code nobody has redeemed yet; a redeemed code can only be disabled so its history stays. */
    public function destroy(Request $request, AccessCode $code): JsonResponse
    {
        Access::authorize($request->user(), $code, 'codes.manage');
        abort_if(
            DB::table('access_code_redemptions')->where('access_code_id', $code->id)->exists(),
            409,
            'This code was already redeemed, so it can only be disabled.',
        );
        $code->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function redeem(Request $request, EnrollmentService $enrollments, WalletService $wallet): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Student && $user->student, 403, 'Only students can redeem codes.');
        $student = $user->student;
        $value = Str::upper(trim($request->validate(['code' => ['required', 'string', 'max:40']])['code']));

        $result = DB::transaction(function () use ($value, $student, $user, $enrollments, $wallet): array {
            $code = AccessCode::query()->where('code', $value)->lockForUpdate()->first();

            if (! $code || $code->status !== 'active') {
                throw new HttpException(422, 'This code is invalid or disabled.');
            }
            if ($code->expires_at?->isPast()) {
                throw new HttpException(422, 'This code has expired.');
            }
            if ($code->used_count >= $code->max_uses) {
                throw new HttpException(422, 'This code has already been used.');
            }
            $sameOwner = ($code->teacher_id !== null && $code->teacher_id === $student->teacher_id)
                || ($code->center_id !== null && $code->center_id === $student->center_id);
            if (! $sameOwner) {
                throw new HttpException(422, 'This code is not valid for your account.');
            }
            if (DB::table('access_code_redemptions')->where('access_code_id', $code->id)->where('student_id', $student->id)->exists()) {
                throw new HttpException(422, 'You already redeemed this code.');
            }

            DB::table('access_code_redemptions')->insert([
                'id' => (string) Str::ulid(),
                'access_code_id' => $code->id,
                'student_id' => $student->id,
                'redeemed_at' => now(),
            ]);
            $code->increment('used_count');

            if ($code->target_type === 'course') {
                $enrollment = $enrollments->enroll($code->course, $student, 'access_code', null, $user, null, $code->duration_days);

                return ['type' => 'course', 'enrollment' => $enrollment->load('course')];
            }

            $tx = $wallet->credit($student, (int) $code->amount_cents, 'access_code', $code->id, $user);

            return ['type' => 'wallet', 'transaction' => $tx, 'wallet_balance_cents' => $tx->balance_after_cents];
        });

        return ApiResponse::success($result);
    }

    private function uniqueCode(): string
    {
        do {
            $code = Str::upper(Str::random(4).'-'.Str::random(4).'-'.Str::random(4));
            $code = strtr($code, ['0' => '7', 'O' => 'X', 'I' => 'K', '1' => '9', 'L' => 'M']);
        } while (AccessCode::query()->where('code', $code)->exists());

        return $code;
    }
}
