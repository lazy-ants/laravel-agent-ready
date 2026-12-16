<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;

/**
 * @internal
 */
final class Url
{
    public static function assertAbsolute(string $url, string $field): void
    {
        $parts = parse_url($url);
        if ($parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ($parts['host'] ?? '') === ''
            || preg_match('/[\s<>"\']/', $url) === 1) {
            throw InvalidProductSchema::field($field, sprintf('"%s" is not an absolute http(s) URL', $url));
        }
    }
}
