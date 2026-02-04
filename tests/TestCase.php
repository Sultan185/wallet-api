<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\CreatesApplication;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
    /**
     * Indicates whether the default seeding should run before each test.
     *
     * @var bool
     */
    protected $seed = false;
}
