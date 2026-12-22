<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Models;

use App\Domain\Academics\Models\Student;
use App\Models\User;
use App\Support\Concerns\HidesWhenUserDeleted;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Center extends Model
{
    use HasUlids, HidesWhenUserDeleted;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'name',
        'address_ar',
        'address_en',
        'grade_levels_ar',
        'grade_levels_en',
        'student_device_limit',
        'onboarding_completed_at',
        'approx_teachers_count',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'approx_teachers_count' => 'integer',
            'approved_at' => 'datetime',
            'grade_levels_ar' => 'array',
            'grade_levels_en' => 'array',
            'student_device_limit' => 'integer',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<Teacher, $this> */
    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
