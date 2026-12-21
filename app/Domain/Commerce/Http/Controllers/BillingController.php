<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Http\Controllers;

use App\Domain\Academics\Models\Student;
use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Commerce\Models\Payment;
use App\Domain\Commerce\Models\WalletTransaction;
use App\Domain\Commerce\Services\EnrollmentService;
use App\Domain\Commerce\Services\WalletService;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Domain\Team\Models\Group;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class BillingController
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly WalletService $wallet,
    ) {}

    // ---------- Enrollments ----------

    public function enrollmentsIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user);

        $page = Enrollment::query()
            ->whereIn('course_id', Access::scope(Course::query()->select('id'), $user))
            ->with(['course:id,title_ar,title_en', 'student.user:id,name,slug'])
            ->when($request->query('course_id'), fn ($q, $c) => $q->where('course_id', $c))
            ->when($request->query('student_id'), fn ($q, $s) => $q->where('student_id', $s))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'enrollments');
    }

    public function enroll(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'course_id' => ['required', 'string', 'exists:courses,id'],
            'student_id' => ['required_without:group_id', 'nullable', 'string', 'exists:students,id'],
            'group_id' => ['required_without:student_id', 'nullable', 'string', 'exists:groups,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $course = Course::query()->findOrFail($data['course_id']);
        Access::authorize($user, $course, 'students.manage');

        $students = collect();
        if (! empty($data['student_id'])) {
            $students->push(Student::query()->findOrFail($data['student_id']));
        }
        if (! empty($data['group_id'])) {
            $group = Group::query()->findOrFail($data['group_id']);
            Access::authorize($user, $group);
            $students = $students->merge($group->students)->unique('id');
        }

        $expires = isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null;
        $created = $students->map(fn (Student $s) => $this->enrollments->enroll($course, $s, 'manual', $expires, $user));
        Audit::log($user, 'enrollments.created', $course, ['students' => $students->pluck('id')->all()]);

        return ApiResponse::success(['enrollments' => $created->values()], [], 201);
    }

    public function cancel(Request $request, Enrollment $enrollment): JsonResponse
    {
        $user = $request->user();
        Access::authorize($user, $enrollment->course, 'students.manage');
        Audit::log($user, 'enrollment.cancelled', $enrollment);

        return ApiResponse::success(['enrollment' => $this->enrollments->cancel($enrollment)]);
    }

    // ---------- Payments ----------

    public function quote(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        $student = $user->role === UserRole::Student
            ? $user->student
            : Student::query()->findOrFail($request->validate(['student_id' => ['required', 'string']])['student_id']);

        abort_unless($student !== null, 404);
        if ($user->role !== UserRole::Student) {
            Access::authorize($user, $course);
        }

        return ApiResponse::success(['quote' => $this->enrollments->quote($course, $student)]);
    }

    public function cash(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'course_id' => ['required', 'string', 'exists:courses,id'],
            'student_id' => ['required', 'string', 'exists:students,id'],
            'amount_cents' => ['required', 'integer', 'min:0'],
            'apply_sibling_discount' => ['sometimes', 'boolean'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $course = Course::query()->findOrFail($data['course_id']);
        Access::authorize($user, $course, 'payments.collect');
        $student = Student::query()->findOrFail($data['student_id']);
        $this->enrollments->assertSameOwner($course, $student);

        $quote = $this->enrollments->quote($course, $student, $data['apply_sibling_discount'] ?? true);

        [$payment, $enrollment] = DB::transaction(function () use ($course, $student, $data, $quote, $user): array {
            $payment = $this->enrollments->recordPayment($course, $student, $data['amount_cents'], $quote['discount_cents'], 'cash', $user, $data['notes'] ?? null);
            $expires = isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null;
            $enrollment = $this->enrollments->enroll($course, $student, 'payment', $expires, $user, $payment->id);

            return [$payment, $enrollment];
        });

        Audit::log($user, 'payment.cash.collected', $payment, ['amount_cents' => $payment->amount_cents]);

        return ApiResponse::success(['payment' => $payment, 'enrollment' => $enrollment, 'quote' => $quote], [], 201);
    }

    /** Student buys a course with wallet balance. */
    public function purchase(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Student && $user->student, 403, 'Only students can purchase courses.');
        $student = $user->student;
        abort_unless($course->isPublished(), 422, 'This course is not available for purchase.');
        $this->enrollments->assertSameOwner($course, $student);

        $quote = $this->enrollments->quote($course, $student);

        [$payment, $enrollment] = DB::transaction(function () use ($course, $student, $quote, $user): array {
            $payment = $this->enrollments->recordPayment($course, $student, $quote['total_cents'], $quote['discount_cents'], 'wallet', $user);
            if ($quote['total_cents'] > 0) {
                $this->wallet->debit($student, $quote['total_cents'], 'course_purchase', $payment->id, $user);
            }
            $enrollment = $this->enrollments->enroll($course, $student, 'wallet', null, $user, $payment->id);

            return [$payment, $enrollment];
        });

        return ApiResponse::success([
            'payment' => $payment,
            'enrollment' => $enrollment,
            'wallet_balance_cents' => $student->fresh()->wallet_balance_cents,
        ], [], 201);
    }

    public function payments(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Payment::query()->with(['course:id,title_ar,title_en', 'student.user:id,name,slug', 'receiver:id,name']);

        if ($user->role === UserRole::Student) {
            $query->where('student_id', $user->student?->id);
        } else {
            Access::requireStaff($user, 'payments.collect');
            Access::scope($query, $user);
        }

        $page = $query
            ->when($request->query('student_id'), fn ($q, $s) => $q->where('student_id', $s))
            ->when($request->query('course_id'), fn ($q, $c) => $q->where('course_id', $c))
            ->when($request->query('method'), fn ($q, $m) => $q->where('method', $m))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('paid_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('paid_at', '<=', $d))
            ->latest('paid_at')
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'payments', null, [
            'total_amount_cents' => (int) (clone $query)->sum('amount_cents'),
        ]);
    }

    public function showPayment(Request $request, Payment $payment): JsonResponse
    {
        $user = $request->user();
        $own = $user->role === UserRole::Student && $user->student?->id === $payment->student_id;
        abort_unless($own || Access::canManageModel($user, $payment), 403, 'This action is unauthorized.');

        return ApiResponse::success(['invoice' => $payment->load(['course', 'student.user:id,name,slug,mobile', 'receiver:id,name'])]);
    }

    // ---------- Wallet ----------

    public function wallet(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Student && $user->student, 403, 'Only students have a wallet.');

        $page = WalletTransaction::query()->where('student_id', $user->student->id)->latest('created_at')->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'transactions', null, ['balance_cents' => $user->student->wallet_balance_cents]);
    }

    public function adjustWallet(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'student_id' => ['required', 'string', 'exists:students,id'],
            'type' => ['required', Rule::in(['credit', 'debit'])],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $student = Student::query()->findOrFail($data['student_id']);
        Access::authorize($user, $student, 'payments.collect');

        $tx = $data['type'] === 'credit'
            ? $this->wallet->credit($student, $data['amount_cents'], 'manual', null, $user, $data['note'] ?? null)
            : $this->wallet->debit($student, $data['amount_cents'], 'manual', null, $user, $data['note'] ?? null);
        Audit::log($user, 'wallet.adjusted', $student, $data);

        return ApiResponse::success(['transaction' => $tx, 'balance_cents' => $tx->balance_after_cents], [], 201);
    }

    public function studentWallet(Request $request, Student $student): JsonResponse
    {
        Access::authorize($request->user(), $student);
        $page = WalletTransaction::query()->where('student_id', $student->id)->latest('created_at')->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'transactions', null, ['balance_cents' => $student->wallet_balance_cents]);
    }
}
