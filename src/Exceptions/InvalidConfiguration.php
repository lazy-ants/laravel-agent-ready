<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Exceptions;

use InvalidArgumentException;

final class InvalidConfiguration extends InvalidArgumentException
{
    public static function because(string $key, string $reason): self
    {
        return new self(sprintf('Invalid agent-ready configuration "%s": %s', $key, $reason));
    }
}
