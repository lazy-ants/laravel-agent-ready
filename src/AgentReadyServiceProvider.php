<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LazyAnts\AgentReady\Http\LlmsTxtController;

final class AgentReadyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agent-ready.php', 'agent-ready');
    }

    public function boot(): void
    {
        $this->registerRoutes();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/agent-ready.php' => config_path('agent-ready.php'),
            ], 'agent-ready-config');
        }
    }

    private function registerRoutes(): void
    {
        if (config('agent-ready.llms.enabled') !== true) {
            return;
        }

        $path = config('agent-ready.llms.path');
        $middleware = config('agent-ready.llms.middleware');

        Route::get(is_string($path) && $path !== '' ? $path : 'llms.txt', LlmsTxtController::class)
            ->middleware(is_array($middleware) ? array_values(array_filter($middleware, 'is_string')) : [])
            ->name('agent-ready.llms');
    }
}
