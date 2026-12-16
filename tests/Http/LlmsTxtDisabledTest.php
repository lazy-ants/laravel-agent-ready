<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Http;

use LazyAnts\AgentReady\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class LlmsTxtDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('agent-ready.llms.enabled', false);
    }

    #[Test]
    public function it_registers_no_route_when_disabled(): void
    {
        $this->get('/llms.txt')->assertNotFound();
    }
}
