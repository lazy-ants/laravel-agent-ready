<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady;

use Illuminate\Support\ServiceProvider;

final class AgentReadyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agent-ready.php', 'agent-ready');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/agent-ready.php' => config_path('agent-ready.php'),
            ], 'agent-ready-config');
        }
    }
}
