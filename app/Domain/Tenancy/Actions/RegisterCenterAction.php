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
     * @param  array{name: string, mobile: string, email?: ?string, password: string, governorate?: ?string, center_name: string, approx_teachers_count?: ?int, address?: ?string}  $data
     */
    public function execute(array $data): Center
    {
        return DB::transaction(function () use ($data): Center {
            $user = User::create([
                'name' => trim($data['name']),
                'mobile' => trim($data['mobile']),
                'email' => isset($data['email']) && $data['email'] !== '' ? strtolower(trim($data['email'])) : null,
                'password' => $data['password'],
                'governorate' => $data['governorate'] ?? null,
                'role' => UserRole::Center,
                'status' => AccountStatus::Pending,
            ]);

            $this->roles->assignRole($user, UserRole::Center);

            $center = Center::create([
                'user_id' => $user->id,
                'name' => trim($data['center_name']),
                'address' => $data['address'] ?? null,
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
