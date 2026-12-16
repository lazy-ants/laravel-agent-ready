<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Http;

use LazyAnts\AgentReady\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class LlmsTxtCustomPathTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('agent-ready.llms.path', 'ai/llms.txt');
        $app['config']->set('agent-ready.store.name', 'Acme');
    }

    #[Test]
    public function it_serves_from_the_configured_path_only(): void
    {
        $this->get('/ai/llms.txt')->assertOk();
        $this->get('/llms.txt')->assertNotFound();
    }
}
