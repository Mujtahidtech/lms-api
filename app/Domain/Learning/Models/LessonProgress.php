<?php

declare(strict_types=1);

namespace App\Domain\Learning\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class LessonProgress extends Model
{
    use HasUlids;

    protected $table = 'lesson_progress';

    /** @var list<string> */
    protected $fillable = ['lesson_id', 'student_id', 'watched_percentage', 'last_position_seconds', 'completed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['watched_percentage' => 'integer', 'last_position_seconds' => 'integer', 'completed_at' => 'datetime'];
    }
}
