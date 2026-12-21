<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionBank extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['title'];

    /** @var list<string> */
    protected $fillable = ['center_id', 'teacher_id', 'title_ar', 'title_en', 'subject'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [];
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
