<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Events;

use App\Domain\Assessments\Models\AssignmentSubmission;
use Illuminate\Foundation\Events\Dispatchable;

final class AssignmentGraded
{
    use Dispatchable;

    public function __construct(public readonly AssignmentSubmission $submission) {}
}
