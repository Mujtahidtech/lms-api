<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Cookie;

const WEB_ORIGIN = 'http://localhost:3000';

function authCookieFrom(TestResponse $response): ?Cookie
{
    foreach ($response->headers->getCookies() as $cookie) {
        if ($cookie->getName() === 'mujtahid_token') {
            return $cookie;
        }
    }

    return null;
}

function cookieTeacher(): void
{
    test()->postJson('/api/v1/auth/teacher/register', [
        'name' => 'Web Teacher', 'email' => 'web@lms.test', 'password' => 'Password123!',
    ])->assertCreated();
    app('auth')->forgetGuards();
}

beforeEach(function (): void {
    // These tests use the default: no X-Auth-Mode header.
    $this->withoutHeader('X-Auth-Mode')->withCredentials();
});

test('login gives the token only as an httpOnly cookie, never in the body', function (): void {
    cookieTeacher();

    // Postman / curl (no Origin) and a browser (Origin) get the same answer.
    foreach ([[], ['Origin' => WEB_ORIGIN]] as $headers) {
        $response = $this->withHeaders($headers)
            ->postJson('/api/v1/auth/login', ['email' => 'web@lms.test', 'password' => 'Password123!'])
            ->assertOk()
            ->assertJsonMissingPath('data.token')
            ->assertJsonPath('data.auth', 'cookie')
            ->assertJsonPath('data.user.email', 'web@lms.test');

        $cookie = authCookieFrom($response);
        expect($cookie)->not->toBeNull()
            ->and($cookie->getValue())->toContain('|')
            ->and($cookie->isHttpOnly())->toBeTrue()
            ->and($cookie->getSameSite())->toBe('lax')
            ->and($cookie->getPath())->toBe('/');
    }

    $this->withHeader('Origin', WEB_ORIGIN)
        ->postJson('/api/v1/auth/login', ['email' => 'web@lms.test', 'password' => 'Password123!'])
        ->assertHeader('Access-Control-Allow-Origin', WEB_ORIGIN)
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});

test('sign-up (center, teacher, supervisor) also gives the cookie only', function (): void {
    $center = $this->postJson('/api/v1/auth/center/register', [
        'name' => 'سنتر', 'email' => 'c-web@lms.test', 'password' => 'Password123!',
    ])->assertCreated()->assertJsonMissingPath('data.token')->assertJsonPath('data.auth', 'cookie')->assertJsonPath('data.access', 'view_only');
    expect(authCookieFrom($center))->not->toBeNull();

    $teacher = $this->postJson('/api/v1/auth/teacher/register', [
        'name' => 'مدرس', 'email' => 't-web@lms.test', 'password' => 'Password123!',
    ])->assertCreated()->assertJsonMissingPath('data.token');
    expect(authCookieFrom($teacher))->not->toBeNull();

    $admin = $this->withHeaders(['X-Admin-Secret' => 'test-admin-secret'])
        ->postJson('/api/v1/auth/mujtahid-admin/register', ['name' => 'Admin', 'email' => 'a-web@lms.test', 'password' => 'Password123!'])
        ->assertCreated()->assertJsonMissingPath('data.token');
    expect(authCookieFrom($admin))->not->toBeNull();
});

test('a mobile app can ask for the token in the body with X-Auth-Mode: token', function (): void {
    cookieTeacher();

    $response = $this->withHeader('X-Auth-Mode', 'token')
        ->postJson('/api/v1/auth/login', ['email' => 'web@lms.test', 'password' => 'Password123!'])->assertOk();

    expect($response->json('data.token'))->toBeString()
        ->and(authCookieFrom($response)?->getValue())->toBe($response->json('data.token'));
});

test('login and sign-up work while an old cookie is still in the jar', function (): void {
    cookieTeacher();

    $this->withUnencryptedCookie('mujtahid_token', '999|stale-token-from-before')
        ->postJson('/api/v1/auth/login', ['email' => 'web@lms.test', 'password' => 'Password123!'])
        ->assertOk();
    $this->withUnencryptedCookie('mujtahid_token', '999|stale-token-from-before')
        ->postJson('/api/v1/auth/teacher/register', ['name' => 'Again', 'email' => 'again@lms.test', 'password' => 'Password123!'])
        ->assertCreated();
});

test('the cookie signs requests in; another site cannot write; logout clears it', function (): void {
    cookieTeacher();
    $token = authCookieFrom($this->postJson('/api/v1/auth/login', ['email' => 'web@lms.test', 'password' => 'Password123!']))->getValue();
    app('auth')->forgetGuards();

    // Reads work with the cookie alone.
    $this->withUnencryptedCookie('mujtahid_token', $token)->getJson('/api/v1/auth/me')
        ->assertOk()->assertJsonPath('data.user.email', 'web@lms.test');
    app('auth')->forgetGuards();

    // A page on another site (Origin or Referer) cannot write with the cookie (CSRF).
    $this->withUnencryptedCookie('mujtahid_token', $token)->withHeaders(['Origin' => 'https://evil.example', 'Accept-Language' => 'en'])
        ->postJson('/api/v1/auth/logout')
        ->assertForbidden()->assertJsonPath('error.code', 'CSRF_ORIGIN_MISMATCH');
    $this->withoutHeader('Origin')->withUnencryptedCookie('mujtahid_token', $token)->withHeaders(['Referer' => 'https://evil.example/page', 'Accept-Language' => 'ar'])
        ->postJson('/api/v1/auth/logout')
        ->assertForbidden()->assertJsonPath('error.message', 'يجب أن يأتي هذا الطلب من تطبيق مجتهد.');
    $this->withoutHeader('Referer');
    app('auth')->forgetGuards();

    // From the frontend it works, and logout clears the cookie and revokes the token.
    $logout = $this->withUnencryptedCookie('mujtahid_token', $token)->withHeader('Origin', WEB_ORIGIN)
        ->postJson('/api/v1/auth/logout')->assertOk();
    expect(authCookieFrom($logout)?->getValue())->toBeEmpty()
        ->and(authCookieFrom($logout)?->getExpiresTime())->toBeLessThan(time());
    app('auth')->forgetGuards();

    // The old cookie no longer works, and the 401 tells the browser to drop it.
    $stale = $this->withUnencryptedCookie('mujtahid_token', $token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    expect(authCookieFrom($stale)?->getExpiresTime())->toBeLessThan(time());
});

test('Postman and curl (no Origin, no Referer) can write with the cookie', function (): void {
    cookieTeacher();
    $token = authCookieFrom($this->postJson('/api/v1/auth/login', ['email' => 'web@lms.test', 'password' => 'Password123!']))->getValue();
    app('auth')->forgetGuards();

    $this->withUnencryptedCookie('mujtahid_token', $token)->postJson('/api/v1/auth/logout')->assertOk();
});

test('a Bearer header wins over the cookie', function (): void {
    cookieTeacher();
    $token = authCookieFrom($this->postJson('/api/v1/auth/login', ['email' => 'web@lms.test', 'password' => 'Password123!']))->getValue();
    app('auth')->forgetGuards();

    $this->withUnencryptedCookie('mujtahid_token', 'not-a-real-token')->withToken($token)
        ->withHeader('Origin', 'https://evil.example')
        ->postJson('/api/v1/auth/logout')->assertOk();
});

test('CORS: only the listed frontends get credentials', function (): void {
    $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
        'HTTP_ORIGIN' => WEB_ORIGIN,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
    ])->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', WEB_ORIGIN)
        ->assertHeader('Access-Control-Allow-Credentials', 'true');

    $other = $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
        'HTTP_ORIGIN' => 'https://evil.example',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
    ]);
    expect($other->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://evil.example');
});
