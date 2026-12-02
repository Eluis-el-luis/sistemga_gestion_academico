<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        require_once __DIR__.'/Support/Lab/autoload.php';
        \Tests\Support\Lab\Campaign::requireEnabled('regular');
        parent::setUp();
    }

    public function createApplication()
    {
        require_once __DIR__.'/Support/Lab/autoload.php';
        // Also covers callers that skip the local setUp(). Future 01D integration
        // must install LaravelBridge BEFORE Kernel::bootstrap, not after parent.
        \Tests\Support\Lab\Campaign::requireEnabled('regular');
    }
}
