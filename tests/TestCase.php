<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public static function ensureTestingDatabase(string $database): void
    {
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Tests must run against a database whose name ends in _test, got [{$database}].");
        }
    }

    protected function setUpTraits(): array
    {
        self::ensureTestingDatabase((string) config('database.connections.'.config('database.default').'.database'));

        return parent::setUpTraits();
    }
}
