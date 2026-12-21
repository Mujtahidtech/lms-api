<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Models;

use App\Domain\Academics\Models\Student;
use App\Domain\Learning\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['number', 'center_id', 'teacher_id', 'student_id', 'course_id', 'amount_cents', 'discount_cents', 'method', 'status', 'received_by', 'notes', 'paid_at', 'voided_at', 'voided_by', 'void_reason'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'discount_cents' => 'integer', 'paid_at' => 'datetime', 'voided_at' => 'datetime'];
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

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
