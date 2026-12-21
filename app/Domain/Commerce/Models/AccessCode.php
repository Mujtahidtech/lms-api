<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Models;

use App\Domain\Learning\Models\Course;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessCode extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['center_id', 'teacher_id', 'batch_code', 'code', 'target_type', 'course_id', 'amount_cents', 'duration_days', 'max_uses', 'used_count', 'expires_at', 'status', 'created_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'duration_days' => 'integer', 'max_uses' => 'integer', 'used_count' => 'integer', 'expires_at' => 'datetime'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
