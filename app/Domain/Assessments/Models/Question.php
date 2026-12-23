<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Support\Concerns\HasBilingual;
use App\Support\FileStorage;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read ExamQuestion $pivot
 */
class Question extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['body', 'explanation'];

    /** @var list<string> */
    protected $fillable = ['question_bank_id', 'type', 'body_ar', 'body_en', 'image_path', 'points', 'correct_boolean', 'explanation_ar', 'explanation_en', 'allow_image_answer'];

    /** @var list<string> */
    protected $appends = ['image_url'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['points' => 'float', 'correct_boolean' => 'boolean', 'allow_image_answer' => 'boolean'];
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->imageLink();
    }

    /** A short-lived link to the question's image, or null when it has none. */
    public function imageLink(?DateTimeInterface $expiresAt = null): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return FileStorage::link($this->image_path, 'media.question', ['question' => $this->id],
            $expiresAt ?? now()->addMinutes((int) config('lms.uploads.temporary_url_minutes', 120)));
    }

    /** @return BelongsTo<QuestionBank, $this> */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    /** @return HasMany<QuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort');
    }
}
