<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Domain\Learning\Models\Course;
use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['title', 'description'];

    /** @var list<string> */
    protected $fillable = ['center_id', 'teacher_id', 'course_id', 'lesson_id', 'group_id', 'title_ar', 'title_en', 'description_ar', 'description_en', 'attachment_path', 'max_score', 'due_at', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'max_score' => 'integer', 'due_at' => 'datetime'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<AssignmentSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
