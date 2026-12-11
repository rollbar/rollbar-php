<?php namespace Rollbar;

use PHPUnit\Framework\TestCase;

abstract class BaseRollbarTest extends TestCase
{
    /**
     * Used when ROLLBAR_ACCESS_TOKEN is not set. It is well formed but not a
     * real token, so tests that only build payloads or configs still pass,
     * while tests that send to the API fail with 403.
     */
    const DEFAULT_ACCESS_TOKEN = '00000000000000000000000000000000';
    
    public function tearDown(): void
    {
        Rollbar::destroy();
        parent::tearDown();
    }

    public function getTestAccessToken()
    {
        // CI sets ROLLBAR_ACCESS_TOKEN from the repository's Actions secret.
        $token = getenv('ROLLBAR_ACCESS_TOKEN');
        return $token !== false && $token !== '' ? $token : static::DEFAULT_ACCESS_TOKEN;
    }
}
