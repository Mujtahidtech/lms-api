<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Support\Concerns\HasBilingual;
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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['points' => 'float', 'correct_boolean' => 'boolean', 'allow_image_answer' => 'boolean'];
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
