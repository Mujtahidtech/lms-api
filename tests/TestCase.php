<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Most tests act like the mobile app: token in the body, sent as Bearer.
        // Cookie-only sign-in (the default for every client) is covered in HttpOnlyCookieAuthTest.
        $this->withHeader('X-Auth-Mode', 'token');
    }
}
