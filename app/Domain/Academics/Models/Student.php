<?php

declare(strict_types=1);

namespace App\Domain\Academics\Models;

use App\Domain\Commerce\Models\Enrollment;
use App\Domain\Team\Models\Group;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use App\Models\User;
use App\Support\Concerns\HidesWhenUserDeleted;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasUlids, HidesWhenUserDeleted;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'center_id',
        'teacher_id',
        'parent_mobile',
        'sibling_group_code',
        'wallet_balance_cents',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['wallet_balance_cents' => 'integer'];
    }

    /** @return BelongsToMany<Group, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')->withTimestamps();
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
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

    /** @return BelongsTo<Teacher, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsToMany<Guardian, $this> */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withTimestamps();
    }
}
