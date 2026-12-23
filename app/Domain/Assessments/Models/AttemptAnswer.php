<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptAnswer extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['exam_attempt_id', 'question_id', 'selected_option_id', 'boolean_answer', 'essay_text', 'answer_image_path', 'is_correct', 'points_awarded'];

    /** @var list<string> */
    protected $appends = ['answer_image_url'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['boolean_answer' => 'boolean', 'is_correct' => 'boolean', 'points_awarded' => 'float'];
    }

    /** A short-lived link to the photo the student answered with, or null when there is none. */
    public function getAnswerImageUrlAttribute(): ?string
    {
        if (! $this->answer_image_path) {
            return null;
        }

        return FileStorage::link($this->answer_image_path, 'media.answer', ['answer' => $this->id],
            now()->addMinutes((int) config('lms.uploads.temporary_url_minutes', 120)));
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /** @return BelongsTo<ExamAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }
}
