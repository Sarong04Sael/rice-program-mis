<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The dashboard layer caches aggregates (with an invalidation version
        // bumped only by controller writes). Seeding happens per-test via
        // factories, so a stale cache from a previous test would leak stale
        // metrics. Flushing per test keeps every test isolated and green.
        Cache::flush();
    }
}
