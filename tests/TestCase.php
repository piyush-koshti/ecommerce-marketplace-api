<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\ParallelTesting;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! ParallelTesting::token()) {
            ParallelTesting::resolveTokenUsing(static fn (): string => 'phpunit_'.getmypid());
        }
    }
}
