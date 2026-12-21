<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Academics\Models\Guardian;
use App\Domain\Academics\Models\Student;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Identity\Models\UserDevice;
use App\Domain\Team\Models\Assistant;
use App\Domain\Tenancy\Models\Center;
use App\Domain\Tenancy\Models\Teacher;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUlids, Notifiable, SoftDeletes;

    protected string $guard_name = 'web';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'email',
        'mobile',
        'role',
        'status',
        'governorate_ar',
        'governorate_en',
        'locale',
        'password',
        'email_verified_at',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => AccountStatus::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return HasOne<Center, $this> */
    public function center(): HasOne
    {
        return $this->hasOne(Center::class);
    }

    /** @return HasOne<Teacher, $this> */
    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    /** @return HasOne<Student, $this> */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /** @return HasOne<Guardian, $this> */
    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    /** @return HasOne<Assistant, $this> */
    public function assistant(): HasOne
    {
        return $this->hasOne(Assistant::class);
    }

    /** @return HasMany<UserDevice, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function isSupervisor(): bool
    {
        return $this->role === UserRole::Supervisor;
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }
}
