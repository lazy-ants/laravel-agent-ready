<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Robots;

use LazyAnts\AgentReady\Robots\RobotsFile;
use LazyAnts\AgentReady\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class RobotsIntegrationTest extends TestCase
{
    private string $path;

    protected function defineEnvironment($app): void
    {
        $this->path = sys_get_temp_dir().'/agent-ready-robots-'.bin2hex(random_bytes(6)).'.txt';
        file_put_contents($this->path, "User-agent: *\nDisallow: /admin\n");
        $app['config']->set('agent-ready.robots.route', true);
        $app['config']->set('agent-ready.robots.file', $this->path);
        $app['config']->set('agent-ready.robots.sitemap', 'https://acme.test/sitemap.xml');
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
        parent::tearDown();
    }

    #[Test]
    public function the_route_serves_the_merged_file(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $body = (string) $response->getContent();
        self::assertStringStartsWith("User-agent: *\nDisallow: /admin\n\n", $body);
        self::assertStringContainsString("User-agent: ChatGPT-User\nAllow: /\nDisallow: /cart", $body);
        self::assertStringContainsString("User-agent: GPTBot\nDisallow: /\n", $body);
        self::assertStringEndsWith("Sitemap: https://acme.test/sitemap.xml\n", $body);
        self::assertSame('text/plain; charset=utf-8', $response->headers->get('Content-Type'));
    }

    #[Test]
    public function the_route_supports_conditional_requests(): void
    {
        $etag = (string) $this->get('/robots.txt')->headers->get('ETag');

        $this->get('/robots.txt', ['If-None-Match' => $etag])->assertStatus(304);
    }

    #[Test]
    public function the_command_prints_the_merged_file_without_touching_it(): void
    {
        $before = file_get_contents($this->path);

        $this->command('agent-ready:robots')
            ->expectsOutputToContain('User-agent: GPTBot')
            ->assertSuccessful();

        self::assertSame($before, file_get_contents($this->path));
    }

    #[Test]
    public function the_command_writes_the_file_on_request(): void
    {
        $this->command('agent-ready:robots --write')->assertSuccessful();

        $written = (string) file_get_contents($this->path);
        self::assertStringContainsString('User-agent: GPTBot', $written);
        self::assertStringStartsWith("User-agent: *\nDisallow: /admin\n", $written);
    }

    #[Test]
    public function the_command_fails_cleanly_when_the_directory_is_missing(): void
    {
        config(['agent-ready.robots.file' => '/nonexistent-dir-xyz/robots.txt']);
        $this->app?->forgetInstance(RobotsFile::class);

        $this->command('agent-ready:robots --write')->assertFailed();
    }
}
