<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Exceptions;

use InvalidArgumentException;

final class InvalidProductSchema extends InvalidArgumentException
{
    public static function field(string $field, string $reason): self
    {
        return new self(sprintf('Invalid product schema field "%s": %s', $field, $reason));
    }
}
