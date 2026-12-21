<?php

declare(strict_types=1);

namespace App\Domain\Learning\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonAsset extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $hidden = ['file_path'];

    /** @var list<string> */
    protected $fillable = ['lesson_id', 'type', 'file_path', 'original_name', 'mime', 'size_bytes', 'external_url', 'video_provider', 'video_id', 'duration_seconds'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'duration_seconds' => 'integer'];
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
