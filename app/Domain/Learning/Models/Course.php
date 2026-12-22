<?php

declare(strict_types=1);

namespace App\Domain\Learning\Models;

use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Tenancy\Models\Teacher;
use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['title', 'description', 'grade_level'];

    /** @var list<string> */
    protected $fillable = ['center_id', 'teacher_id', 'title_ar', 'title_en', 'description_ar', 'description_en', 'grade_level_ar', 'grade_level_en', 'cover_path', 'pricing_type', 'price_cents', 'access_days', 'allow_sibling_discount', 'sibling_discount_percent', 'sequential_lock', 'status', 'published_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'access_days' => 'integer', 'allow_sibling_discount' => 'boolean', 'sibling_discount_percent' => 'integer', 'sequential_lock' => 'boolean', 'published_at' => 'datetime'];
    }

    /** @return BelongsTo<Teacher, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /** @return HasMany<Unit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('sort');
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
