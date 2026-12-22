<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Domain\Academics\Models\Student;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['exam_id', 'student_id', 'attempt_no', 'started_at', 'expires_at', 'submitted_at', 'score', 'max_score', 'status', 'graded_by', 'grader_note'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['attempt_no' => 'integer', 'started_at' => 'datetime', 'expires_at' => 'datetime', 'submitted_at' => 'datetime', 'score' => 'float', 'max_score' => 'float'];
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return HasMany<AttemptAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class, 'exam_attempt_id');
    }
}
