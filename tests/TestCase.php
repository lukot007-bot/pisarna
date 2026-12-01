<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Testi ne potrebujejo zgrajenih sredstev (npm run build).
        $this->withoutVite();
    }
}
