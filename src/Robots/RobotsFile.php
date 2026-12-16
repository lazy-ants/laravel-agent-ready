<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Robots;

use RuntimeException;

final class RobotsFile
{
    public function __construct(private readonly RobotsPolicy $policy, private readonly string $path) {}

    public function path(): string
    {
        return $this->path;
    }

    public function current(): string
    {
        if (! is_file($this->path)) {
            return '';
        }

        $content = file_get_contents($this->path);
        if ($content === false) {
            throw new RuntimeException(sprintf('Cannot read %s.', $this->path));
        }

        return $content;
    }

    public function merged(): string
    {
        return $this->policy->merge($this->current());
    }

    /**
     * Writes the merged file through a temporary file so a crawler never reads a half-written robots.txt.
     */
    public function write(): void
    {
        $directory = dirname($this->path);
        if (! is_dir($directory) || ! is_writable($directory)) {
            throw new RuntimeException(sprintf('Directory %s is not writable.', $directory));
        }

        $temporary = tempnam($directory, 'robots');
        if ($temporary === false) {
            throw new RuntimeException(sprintf('Cannot create a temporary file in %s.', $directory));
        }

        $mode = is_file($this->path) ? fileperms($this->path) : false;
        if (file_put_contents($temporary, $this->merged()) === false || ! rename($temporary, $this->path)) {
            @unlink($temporary);
            throw new RuntimeException(sprintf('Cannot write %s.', $this->path));
        }
        chmod($this->path, $mode !== false ? $mode & 0777 : 0644);
    }
}
