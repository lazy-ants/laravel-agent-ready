<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use LazyAnts\AgentReady\AgentReadyServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [AgentReadyServiceProvider::class];
    }
}
