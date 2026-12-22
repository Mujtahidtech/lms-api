<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['body'];

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['question_id', 'body_ar', 'body_en', 'is_correct', 'sort'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'sort' => 'integer'];
    }
}
