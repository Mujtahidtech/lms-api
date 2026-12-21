<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Domain\Academics\Models\Student;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['assignment_id', 'student_id', 'file_path', 'notes', 'score', 'feedback', 'graded_by', 'graded_at', 'submitted_at', 'is_late'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['score' => 'float', 'graded_at' => 'datetime', 'submitted_at' => 'datetime', 'is_late' => 'boolean'];
    }

    /** @return BelongsTo<Assignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
