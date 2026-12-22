<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Models;

use App\Domain\Academics\Models\Student;
use App\Domain\Learning\Models\Course;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['course_id', 'student_id', 'source', 'status', 'starts_at', 'expires_at', 'payment_id', 'created_by', 'expiring_notified_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'expiring_notified_at' => 'datetime'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
