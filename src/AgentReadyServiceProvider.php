<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LazyAnts\AgentReady\Console\CheckCommand;
use LazyAnts\AgentReady\Console\RobotsCommand;
use LazyAnts\AgentReady\Http\LlmsTxtController;
use LazyAnts\AgentReady\Http\RobotsTxtController;
use LazyAnts\AgentReady\Robots\RobotsFile;
use LazyAnts\AgentReady\Robots\RobotsPolicy;
use LazyAnts\AgentReady\View\Components\ProductJsonLd;

final class AgentReadyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agent-ready.php', 'agent-ready');

        $this->app->singleton(RobotsPolicy::class, function (Application $app): RobotsPolicy {
            $config = config('agent-ready.robots');
            $config = is_array($config) ? $config : [];

            /** @var array<string, mixed> $config */
            return RobotsPolicy::fromConfig($config);
        });
        $this->app->singleton(RobotsFile::class, function (Application $app): RobotsFile {
            $path = config('agent-ready.robots.file');

            return new RobotsFile($app->make(RobotsPolicy::class), is_string($path) && $path !== '' ? $path : public_path('robots.txt'));
        });
    }

    public function boot(): void
    {
        $this->registerRoutes();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'agent-ready');
        Blade::component('agent-ready::product-jsonld', ProductJsonLd::class);

        if ($this->app->runningInConsole()) {
            $this->commands([RobotsCommand::class, CheckCommand::class]);
            $this->publishes([
                __DIR__.'/../config/agent-ready.php' => config_path('agent-ready.php'),
            ], 'agent-ready-config');
        }
    }

    private function registerRoutes(): void
    {
        if (config('agent-ready.robots.route') === true) {
            Route::get('robots.txt', RobotsTxtController::class)->name('agent-ready.robots');
        }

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
