<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Models;

use App\Domain\Academics\Models\Student;
use App\Domain\Learning\Models\Course;
use App\Domain\Team\Models\Group;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = [
        'center_id', 'teacher_id', 'student_id', 'group_id', 'course_id', 'lesson_id', 'live_session_id',
        'date', 'status', 'note', 'recorded_by', 'recorded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'recorded_at' => 'datetime'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
