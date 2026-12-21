<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Events;

use App\Domain\Assessments\Models\ExamAttempt;
use Illuminate\Foundation\Events\Dispatchable;

final class ExamAttemptGraded
{
    use Dispatchable;

    public function __construct(public readonly ExamAttempt $attempt) {}
}
