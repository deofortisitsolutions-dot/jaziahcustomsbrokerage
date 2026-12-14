<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $connection = $this->app['config']->get('database.default');
        $database = $this->app['config']->get("database.connections.{$connection}.database");
        if (! $this->app->environment('testing') || $connection !== 'sqlite' || $database !== ':memory:') {
            throw new \RuntimeException('Refusing to run a test against the live application database.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $privateRoot = sys_get_temp_dir()
            .DIRECTORY_SEPARATOR.'jaziah-tests'
            .DIRECTORY_SEPARATOR.'private';
        File::ensureDirectoryExists($privateRoot);
        config(['filesystems.disks.local.root' => $privateRoot]);
        Storage::forgetDisk('local');
    }
}
