<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Robots;

use LazyAnts\AgentReady\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class RobotsRouteOffTest extends TestCase
{
    #[Test]
    public function the_robots_route_is_off_by_default(): void
    {
        $this->get('/robots.txt')->assertNotFound();
    }
}
