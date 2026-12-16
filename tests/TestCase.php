<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Illuminate\Testing\PendingCommand;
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

    protected function command(string $command): PendingCommand
    {
        $pending = $this->artisan($command);
        self::assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }
}
