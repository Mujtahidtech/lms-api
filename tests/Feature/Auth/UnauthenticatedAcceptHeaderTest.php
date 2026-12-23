<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

test('a signed-out request gets 401 JSON whatever its Accept header is', function (string $accept): void {
    $this->get('/api/v1/auth/me', ['Accept' => $accept])
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('error.code', 'UNAUTHENTICATED');

    $this->post('/api/v1/courses', [], ['Accept' => $accept])->assertUnauthorized();
})->with(['*/*', 'text/html', 'application/json, text/plain, */*', 'application/json']);

test('no protected GET endpoint answers a signed-out request with a server error', function (): void {
    $failures = [];
    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! str_starts_with($route->uri(), 'api/') || ! in_array('GET', $route->methods(), true) || ! in_array('auth:sanctum', $route->gatherMiddleware(), true)) {
            continue;
        }
        $status = $this->get('/'.preg_replace('/\{[^}]+\}/', 'missing', $route->uri()), ['Accept' => '*/*'])->getStatusCode();
        if ($status !== 401) {
            $failures[$route->uri()] = $status;
        }
    }

    expect($failures)->toBe([]);
});
