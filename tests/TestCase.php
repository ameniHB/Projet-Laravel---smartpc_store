<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Les tests n'ont pas besoin des assets compilés par Vite.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
