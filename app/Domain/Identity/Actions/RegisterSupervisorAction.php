<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Contracts\RoleProvisionerContract;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RegisterSupervisorAction
{
    public function __construct(private readonly RoleProvisionerContract $roles) {}

    /**
     * Create a supervisor account with full platform permissions.
     *
     * @param  array{name: string, email: string, password: string, mobile?: ?string, governorate_ar?: ?string, governorate_en?: ?string, locale?: ?string}  $data
     * @return array{user: User, token: string}
     */
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'mobile' => isset($data['mobile']) && $data['mobile'] !== '' ? trim($data['mobile']) : null,
                'governorate_ar' => $data['governorate_ar'] ?? null,
                'governorate_en' => $data['governorate_en'] ?? null,
                'locale' => $data['locale'] ?? 'ar',
                'password' => $data['password'],
                'role' => UserRole::Supervisor,
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ]);

            $this->roles->assignRole($user, UserRole::Supervisor);

            activity('auth')
                ->causedBy($user)
                ->performedOn($user)
                ->event('supervisor.registered')
                ->log('Supervisor registered via Mujtahid Admin Register.');

            $token = $user->createToken('api')->plainTextToken;

            return [
                'user' => $user,
                'token' => $token,
            ];
        });
    }
}
