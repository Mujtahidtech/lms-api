<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property string $id
 * @property string $exam_id
 * @property string $question_id
 * @property float $points
 * @property int $sort
 */
class ExamQuestion extends Pivot
{
    protected $table = 'exam_questions';

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['points' => 'float', 'sort' => 'integer'];
    }
}
