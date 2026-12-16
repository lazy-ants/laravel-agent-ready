<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests;

use LazyAnts\AgentReady\AgentReadyServiceProvider;
use PHPUnit\Framework\Attributes\Test;

final class ServiceProviderTest extends TestCase
{
    #[Test]
    public function it_merges_the_package_configuration(): void
    {
        self::assertIsArray(config('agent-ready'));
        self::assertArrayHasKey('store', config('agent-ready'));
    }

    #[Test]
    public function it_falls_back_to_the_application_name_for_the_store_name(): void
    {
        self::assertSame(config('app.name'), config('agent-ready.store.name'));
    }

    #[Test]
    public function it_registers_the_config_publish_tag(): void
    {
        $paths = AgentReadyServiceProvider::pathsToPublish(AgentReadyServiceProvider::class, 'agent-ready-config');

        self::assertCount(1, $paths);
        self::assertStringEndsWith('config/agent-ready.php', (string) array_key_first($paths));
    }
}
