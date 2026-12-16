<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Console;

use Illuminate\Console\Command;
use LazyAnts\AgentReady\Robots\RobotsFile;
use RuntimeException;

final class RobotsCommand extends Command
{
    protected $signature = 'agent-ready:robots {--write : Write the merged result to the robots.txt file instead of printing it}';

    protected $description = 'Show or write robots.txt with the AI crawler policy merged in';

    public function handle(RobotsFile $file): int
    {
        if ($this->option('write') !== true) {
            $this->output->write($file->merged());

            return self::SUCCESS;
        }

        try {
            $file->write();
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf('Wrote %s', $file->path()));

        return self::SUCCESS;
    }
}
