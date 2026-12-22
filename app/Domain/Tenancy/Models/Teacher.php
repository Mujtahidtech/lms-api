<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Models;

use App\Domain\Academics\Models\Student;
use App\Models\User;
use App\Support\Concerns\HidesWhenUserDeleted;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    use HasUlids, HidesWhenUserDeleted;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'center_id',
        'is_independent',
        'subject_ar',
        'subject_en',
        'student_device_limit',
        'onboarding_completed_at',
        'grade_levels_ar',
        'grade_levels_en',
        'approx_students_count',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_independent' => 'boolean',
            'grade_levels_ar' => 'array',
            'grade_levels_en' => 'array',
            'approx_students_count' => 'integer',
            'approved_at' => 'datetime',
            'student_device_limit' => 'integer',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Center, $this> */
    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeIndependent(Builder $query): void
    {
        $query->where('is_independent', true)->whereNull('center_id');
    }

    /** @param  Builder<self>  $query */
    public function scopeCenterAffiliated(Builder $query): void
    {
        $query->where('is_independent', false)->whereNotNull('center_id');
    }
}
