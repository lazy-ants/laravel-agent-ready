<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Robots;

use LazyAnts\AgentReady\Robots\RobotsFile;
use LazyAnts\AgentReady\Robots\RobotsPolicy;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RobotsFileTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/agent-ready-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    #[Test]
    public function a_missing_file_reads_as_empty(): void
    {
        $file = new RobotsFile(new RobotsPolicy([], ['GPTBot']), $this->directory.'/robots.txt');

        self::assertSame('', $file->current());
        self::assertSame("User-agent: GPTBot\nDisallow: /\n", $file->merged());
    }

    #[Test]
    public function it_merges_into_the_existing_file(): void
    {
        file_put_contents($this->directory.'/robots.txt', "User-agent: *\nDisallow: /admin\n");
        $file = new RobotsFile(new RobotsPolicy([], ['GPTBot']), $this->directory.'/robots.txt');

        self::assertSame("User-agent: *\nDisallow: /admin\n\nUser-agent: GPTBot\nDisallow: /\n", $file->merged());
    }

    #[Test]
    public function writing_replaces_the_file_and_is_idempotent(): void
    {
        $path = $this->directory.'/robots.txt';
        file_put_contents($path, "User-agent: *\nDisallow: /admin\n");
        chmod($path, 0600);
        $file = new RobotsFile(new RobotsPolicy([], ['GPTBot']), $path);

        $file->write();
        $first = (string) file_get_contents($path);
        $file->write();

        self::assertStringContainsString('User-agent: GPTBot', $first);
        self::assertSame($first, file_get_contents($path));
        self::assertSame(0600, fileperms($path) & 0777);
        self::assertSame([$path], glob($this->directory.'/*'), 'no temporary file is left behind');
    }

    #[Test]
    public function a_new_file_is_world_readable(): void
    {
        $path = $this->directory.'/robots.txt';
        (new RobotsFile(new RobotsPolicy([], ['GPTBot']), $path))->write();

        self::assertSame(0644, fileperms($path) & 0777);
    }

    #[Test]
    public function writing_into_a_missing_directory_fails(): void
    {
        $file = new RobotsFile(new RobotsPolicy, $this->directory.'/nope/robots.txt');

        $this->expectException(RuntimeException::class);

        $file->write();
    }
}
