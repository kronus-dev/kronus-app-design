<?php

namespace Tests;

use App\Support\SignInSession;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Screens sit behind the simulated sign-in; tests start signed in
        // (SignInTest signs out first).
        session([SignInSession::SIGNED_IN => true]);
    }
}
