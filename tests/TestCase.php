<?php

namespace Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use ReusableAdminUi\AdminUiServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    /**
     * Register the package under test in Testbench's Laravel application.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            AdminUiServiceProvider::class,
        ];
    }
}
