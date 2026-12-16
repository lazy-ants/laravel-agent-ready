<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Llms;

use InvalidArgumentException;

final readonly class Link
{
    public string $title;

    public ?string $description;

    public function __construct(string $title, public string $url, ?string $description = null)
    {
        $this->title = self::singleLine($title);
        if ($this->title === '') {
            throw new InvalidArgumentException('A link needs a non-empty title.');
        }

        $parts = parse_url($url);
        if ($parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ($parts['host'] ?? '') === ''
            || preg_match('/[\s<>()]/', $url) === 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not an absolute http(s) URL without spaces or brackets.', $url));
        }

        $description = $description === null ? null : self::singleLine($description);
        $this->description = $description === '' ? null : $description;
    }

    public function toMarkdown(): string
    {
        $title = str_replace(['\\', '[', ']'], ['\\\\', '\\[', '\\]'], $this->title);
        $line = sprintf('- [%s](%s)', $title, $this->url);

        return $this->description === null ? $line : $line.': '.$this->description;
    }

    private static function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}
