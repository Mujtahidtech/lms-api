<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Domain\Learning\Models\Course;
use App\Domain\Team\Models\Group;
use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['title', 'description'];

    /** @var list<string> */
    protected $fillable = ['center_id', 'teacher_id', 'course_id', 'unit_id', 'chapter_id', 'lesson_id', 'group_id', 'is_surprise', 'title_ar', 'title_en', 'description_ar', 'description_en', 'duration_minutes', 'max_attempts', 'pass_percent', 'show_result_immediately', 'shuffle_questions', 'opens_at', 'closes_at', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_surprise' => 'boolean', 'duration_minutes' => 'integer', 'max_attempts' => 'integer', 'pass_percent' => 'integer', 'show_result_immediately' => 'boolean', 'shuffle_questions' => 'boolean', 'opens_at' => 'datetime', 'closes_at' => 'datetime'];
    }

    /** @return BelongsToMany<Question, $this, ExamQuestion> */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'exam_questions')->using(ExamQuestion::class)->withPivot(['id', 'points', 'sort'])->orderByPivot('sort');
    }

    /** @return HasMany<ExamAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'published'
            && ($this->opens_at === null || $this->opens_at->isPast())
            && ($this->closes_at === null || $this->closes_at->isFuture());
    }
}
