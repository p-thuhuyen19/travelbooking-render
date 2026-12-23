<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        foreach (['CACHE_STORE'=>'array','SESSION_DRIVER'=>'array','MAIL_MAILER'=>'array'] as $key=>$value) {
            putenv($key.'='.$value);
            $_ENV[$key]=$value;
            $_SERVER[$key]=$value;
        }
        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Docker Compose injects file drivers. Tests must not share the local
        // session or rate-limit files even when those environment values win.
        config(['cache.default'=>'array', 'cache.limiter'=>'array', 'session.driver'=>'array', 'mail.default'=>'array']);
    }
}
