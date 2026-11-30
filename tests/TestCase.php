<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = config('database.default');
        $database = (string) config("database.connections.$connection.database");
        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new \RuntimeException('Pruebas detenidas: usa :memory: o una base con sufijo _test. Ejecuta php artisan config:clear.');
        }

        return $app;
    }
}
