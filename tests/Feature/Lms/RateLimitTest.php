<?php

declare(strict_types=1);

test('code redemption is limited to 10 attempts a minute', function (): void {
    $w = lmsWorld();
    $token = lmsStudentToken($w['s1']);

    foreach (range(1, 10) as $i) {
        asToken($token)->postJson('/api/v1/access-codes/redeem', ['code' => 'NOT-A-CODE'])->assertUnprocessable();
    }

    asToken($token)->postJson('/api/v1/access-codes/redeem', ['code' => 'NOT-A-CODE'])->assertStatus(429);
});
