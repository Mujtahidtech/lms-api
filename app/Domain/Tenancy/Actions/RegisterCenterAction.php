<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Tenancy\Models\Center;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RegisterCenterAction
{
    public function __construct(private readonly RoleProvisionerContract $roles) {}

    /**
     * Register a new center account in pending status awaiting supervisor approval.
     *
     * @param  array{name: string, email: string, mobile?: ?string, password: string, governorate_ar?: ?string, governorate_en?: ?string, locale?: ?string, approx_teachers_count?: ?int, address_ar?: ?string, address_en?: ?string}  $data
     */
    public function execute(array $data): Center
    {
        return DB::transaction(function () use ($data): Center {
            $user = User::create([
                'name' => trim($data['name']),
                'mobile' => isset($data['mobile']) && $data['mobile'] !== '' ? trim($data['mobile']) : null,
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'governorate_ar' => $data['governorate_ar'] ?? null,
                'governorate_en' => $data['governorate_en'] ?? null,
                'locale' => $data['locale'] ?? 'ar',
                'role' => UserRole::Center,
                'status' => AccountStatus::Pending,
            ]);

            $this->roles->assignRole($user, UserRole::Center);

            $center = Center::create([
                'user_id' => $user->id,
                'name' => trim($data['name']),
                'address_ar' => $data['address_ar'] ?? null,
                'address_en' => $data['address_en'] ?? null,
                'approx_teachers_count' => $data['approx_teachers_count'] ?? null,
            ]);

            activity('tenancy')
                ->causedBy($user)
                ->performedOn($center)
                ->event('center.registered')
                ->log('Center registered and awaiting supervisor approval.');

            return $center->load('user');
        });
    }
}
