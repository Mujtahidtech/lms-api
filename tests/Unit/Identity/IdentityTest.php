<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\LoginAction;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Domain\Identity\Models\UserDevice;
use App\Domain\Tenancy\Actions\RegisterCenterAction;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

function runActiveMiddleware(User $user, string $method): Response
{
    $request = Request::create('/api/v1/anything', $method);
    $request->setUserResolver(fn () => $user);

    return (new EnsureAccountIsActive)->handle($request, fn () => response()->json(['passed' => true]));
}

describe('LoginAction', function (): void {
    it('logs in by email, mobile or slug and names the token after the device', function (): void {
        $teacher = unitTeacher(null, '01012345678');
        $login = app(LoginAction::class);

        $byMobile = $login->execute('01012345678', 'Password123!', 'laptop-1', 'Laptop');
        expect($byMobile['user']->id)->toBe($teacher->user_id)
            ->and($byMobile['token'])->toBeString()
            ->and($teacher->user->tokens()->latest('id')->first()->name)->toStartWith('device:');

        $teacher->user->update(['email' => 'teacher@lms.test']);
        expect($login->execute('  teacher@lms.test ', 'Password123!'))->toHaveKey('token');
    });

    it('rejects a wrong password with 401 INVALID_CREDENTIALS', function (): void {
        unitTeacher(null, '01012345679');

        expect(app(LoginAction::class)->execute('01012345679', 'wrong'))
            ->toMatchArray(['error_code' => 'INVALID_CREDENTIALS', 'status' => 401]);
    });

    it('lets pending accounts in (view-only) but refuses rejected and suspended ones', function (): void {
        $center = app(RegisterCenterAction::class)->execute(['name' => 'O', 'mobile' => '01077777777', 'email' => 'u01077777777@lms.test', 'password' => 'Password123!']);
        $login = app(LoginAction::class);

        expect($login->execute('01077777777', 'Password123!'))->toHaveKey('token');

        $center->user->update(['status' => AccountStatus::Rejected]);
        expect($login->execute('01077777777', 'Password123!'))->toMatchArray(['error_code' => 'ACCOUNT_REJECTED', 'status' => 403]);

        $center->user->update(['status' => AccountStatus::Suspended]);
        expect($login->execute('01077777777', 'Password123!'))->toMatchArray(['error_code' => 'ACCOUNT_SUSPENDED', 'status' => 403]);
    });

    it('enforces the student device limit and blocked devices', function (): void {
        $student = unitStudent(unitTeacher());
        $student->user->update(['password' => 'Secret123!']);
        $login = app(LoginAction::class);

        expect($login->execute($student->user->slug, 'Secret123!', 'phone-a'))->toHaveKey('token')
            ->and($login->execute($student->user->slug, 'Secret123!', 'phone-a'))->toHaveKey('token')
            ->and($login->execute($student->user->slug, 'Secret123!', 'phone-b'))->toMatchArray(['error_code' => 'DEVICE_LIMIT_REACHED']);

        UserDevice::query()->where('device_id', 'phone-a')->update(['is_blocked' => true]);
        expect($login->execute($student->user->slug, 'Secret123!', 'phone-a'))->toMatchArray(['error_code' => 'DEVICE_BLOCKED'])
            ->and($login->execute($student->user->slug, 'Secret123!', 'phone-b'))->toHaveKey('token');
    });

    it('uses the owner device limit', function (): void {
        $teacher = unitTeacher();
        $teacher->update(['student_device_limit' => 2]);
        $student = unitStudent($teacher);
        $student->user->update(['password' => 'Secret123!']);
        $login = app(LoginAction::class);

        expect($login->execute($student->user->slug, 'Secret123!', 'a'))->toHaveKey('token')
            ->and($login->execute($student->user->slug, 'Secret123!', 'b'))->toHaveKey('token')
            ->and($login->execute($student->user->slug, 'Secret123!', 'c'))->toMatchArray(['error_code' => 'DEVICE_LIMIT_REACHED']);
    });
});

describe('EnsureAccountIsActive (view-only for pending accounts)', function (): void {
    it('passes active accounts for reads and writes', function (): void {
        $user = unitTeacher()->user;

        expect(runActiveMiddleware($user, 'GET')->getStatusCode())->toBe(200)
            ->and(runActiveMiddleware($user, 'POST')->getStatusCode())->toBe(200);
    });

    it('lets pending accounts read and refuses their writes', function (string $method, int $status): void {
        $center = app(RegisterCenterAction::class)->execute(['name' => 'O', 'mobile' => '01077777778', 'email' => 'u01077777778@lms.test', 'password' => 'Password123!']);
        $response = runActiveMiddleware($center->user, $method);

        expect($response->getStatusCode())->toBe($status);
        if ($status === 403) {
            expect(json_decode($response->getContent(), true)['error'])->toMatchArray(['code' => 'ACCOUNT_PENDING_APPROVAL', 'errors' => ['access' => 'view_only']]);
        }
    })->with([
        'GET' => ['GET', 200], 'HEAD' => ['HEAD', 200], 'OPTIONS' => ['OPTIONS', 200],
        'POST' => ['POST', 403], 'PUT' => ['PUT', 403], 'PATCH' => ['PATCH', 403], 'DELETE' => ['DELETE', 403],
    ]);

    it('refuses rejected and suspended accounts even for reads', function (AccountStatus $status, string $code): void {
        $user = unitTeacher()->user;
        $user->update(['status' => $status]);
        $response = runActiveMiddleware($user, 'GET');

        expect($response->getStatusCode())->toBe(403)
            ->and(json_decode($response->getContent(), true)['error']['code'])->toBe($code);
    })->with([
        'rejected' => [AccountStatus::Rejected, 'ACCOUNT_REJECTED'],
        'suspended' => [AccountStatus::Suspended, 'ACCOUNT_SUSPENDED'],
    ]);
});

describe('UserRole', function (): void {
    it('includes assistant among directory roles', function (): void {
        expect(UserRole::directoryValues())->toContain('assistant', 'student', 'teacher', 'center');
    });
});
