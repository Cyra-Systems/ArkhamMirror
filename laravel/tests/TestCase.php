<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Skip @vite asset resolution during tests so views don't require a build.
        if (method_exists($this, 'withoutVite')) {
            $this->withoutVite();
        }
    }
}
