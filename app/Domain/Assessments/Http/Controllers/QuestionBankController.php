<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Http\Controllers;

use App\Domain\Assessments\Models\Question;
use App\Domain\Assessments\Models\QuestionBank;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class QuestionBankController
{
    public function index(Request $request): JsonResponse
    {
        Access::requireStaff($request->user(), 'exams.grade');

        $page = Access::scope(QuestionBank::query(), $request->user())
            ->withCount('questions')
            ->when($request->query('search'), fn ($q, $s) => $q->where('title_ar', 'like', "%{$s}%"))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'banks');
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireStaff($user, 'exams.grade');
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'subject_ar' => ['nullable', 'string', 'max:120'],
            'subject_en' => ['nullable', 'string', 'max:120'],
            'teacher_id' => ['nullable', 'string'],
        ]);
        [$centerId, $teacherId] = Access::ownership($user, $data['teacher_id'] ?? null, teacherRequired: false);
        unset($data['teacher_id']);

        return ApiResponse::success(['bank' => QuestionBank::create($data + ['center_id' => $centerId, 'teacher_id' => $teacherId])], [], 201);
    }

    public function show(Request $request, QuestionBank $bank): JsonResponse
    {
        Access::authorize($request->user(), $bank, 'exams.grade');

        return ApiResponse::success(['bank' => $bank->loadCount('questions')]);
    }

    public function update(Request $request, QuestionBank $bank): JsonResponse
    {
        Access::authorize($request->user(), $bank, 'exams.grade');
        $bank->update($request->validate([
            'title_ar' => ['sometimes', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'subject_ar' => ['nullable', 'string', 'max:120'],
            'subject_en' => ['nullable', 'string', 'max:120'],
        ]));

        return ApiResponse::success(['bank' => $bank->fresh()]);
    }

    public function destroy(Request $request, QuestionBank $bank): JsonResponse
    {
        Access::authorize($request->user(), $bank, 'exams.grade');
        $bank->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function questions(Request $request, QuestionBank $bank): JsonResponse
    {
        Access::authorize($request->user(), $bank, 'exams.grade');

        $page = $bank->questions()->with('options')
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest()
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'questions');
    }

    public function storeQuestion(Request $request, QuestionBank $bank): JsonResponse
    {
        Access::authorize($request->user(), $bank, 'exams.grade');
        $data = $this->validateQuestion($request, true);

        $question = DB::transaction(function () use ($bank, $data, $request): Question {
            $question = $bank->questions()->create($this->questionAttributes($data, $request));
            $this->syncOptions($question, $data);

            return $question;
        });

        return ApiResponse::success(['question' => $question->load('options')], [], 201);
    }

    public function showQuestion(Request $request, Question $question): JsonResponse
    {
        Access::authorize($request->user(), $question->bank, 'exams.grade');

        return ApiResponse::success(['question' => $question->load('options')]);
    }

    public function updateQuestion(Request $request, Question $question): JsonResponse
    {
        Access::authorize($request->user(), $question->bank, 'exams.grade');
        $data = $this->validateQuestion($request, false, $question->type);

        DB::transaction(function () use ($question, $data, $request): void {
            $question->update($this->questionAttributes($data, $request));
            if (array_key_exists('options', $data)) {
                $question->options()->delete();
                $this->syncOptions($question, $data);
            }
        });

        return ApiResponse::success(['question' => $question->fresh('options')]);
    }

    public function destroyQuestion(Request $request, Question $question): JsonResponse
    {
        Access::authorize($request->user(), $question->bank, 'exams.grade');
        $question->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    /** Signed route for a question's image. */
    public function image(Question $question): Response
    {
        abort_unless($question->image_path !== null, 404);

        return FileStorage::serve($question->image_path);
    }

    /** @return array<string, mixed> */
    private function validateQuestion(Request $request, bool $creating, ?string $currentType = null): array
    {
        $type = $request->input('type', $currentType);
        $data = $request->validate([
            'type' => [$creating ? 'required' : 'sometimes', Rule::in(['mcq', 'true_false', 'essay'])],
            'body_ar' => [$creating ? 'required' : 'sometimes', 'string'],
            'body_en' => ['nullable', 'string'],
            'points' => [$creating ? 'required' : 'sometimes', 'numeric', 'min:0', 'max:1000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'options' => [$creating && $type === 'mcq' ? 'required' : 'sometimes', 'array', 'min:2', 'max:10'],
            'options.*' => ['required'],
            'correct_index' => [$creating && $type === 'mcq' ? 'required' : 'sometimes', 'integer', 'min:0'],
            'correct_boolean' => [$creating && $type === 'true_false' ? 'required' : 'sometimes', 'boolean'],
            'explanation_ar' => ['nullable', 'string'],
            'explanation_en' => ['nullable', 'string'],
            'allow_image_answer' => ['sometimes', 'boolean'],
        ]);

        if ($type === 'mcq' && isset($data['options'], $data['correct_index']) && $data['correct_index'] >= count($data['options'])) {
            throw ValidationException::withMessages(['correct_index' => ['correct_index must point to one of the options.']]);
        }

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    private function questionAttributes(array $data, Request $request): array
    {
        $attributes = collect($data)->except(['options', 'correct_index', 'image'])->all();
        if ($request->hasFile('image')) {
            $attributes['image_path'] = FileStorage::put($request->file('image'), 'questions');
        }

        return $attributes;
    }

    /** @param  array<string, mixed>  $data */
    private function syncOptions(Question $question, array $data): void
    {
        if ($question->type !== 'mcq' || empty($data['options'])) {
            return;
        }

        foreach (array_values($data['options']) as $i => $option) {
            $question->options()->create([
                'body_ar' => is_array($option) ? ($option['body_ar'] ?? '') : (string) $option,
                'body_en' => is_array($option) ? ($option['body_en'] ?? null) : null,
                'is_correct' => $i === (int) ($data['correct_index'] ?? -1),
                'sort' => $i,
            ]);
        }
    }
}
