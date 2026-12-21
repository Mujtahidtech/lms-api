<?php

declare(strict_types=1);

namespace App\Domain\Learning\Models;

use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['title', 'content'];

    /** @var list<string> */
    protected $fillable = ['course_id', 'unit_id', 'chapter_id', 'title_ar', 'title_en', 'type', 'content_ar', 'content_en', 'available_at', 'is_free_preview', 'sort', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'available_at' => 'datetime', 'is_free_preview' => 'boolean', 'sort' => 'integer'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return BelongsTo<Chapter, $this> */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /** @return HasMany<LessonAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(LessonAsset::class);
    }

    /** @return HasMany<LessonComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(LessonComment::class);
    }

    /** @return HasMany<LessonNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(LessonNote::class);
    }
}
