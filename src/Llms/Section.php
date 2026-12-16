<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Llms;

use InvalidArgumentException;

final readonly class Section
{
    public string $title;

    /**
     * @param  list<Link>  $links
     * @param  bool  $optional  Marks the section as skippable when a short context is needed (the llms.txt "Optional" convention).
     */
    public function __construct(string $title, public array $links, public bool $optional = false)
    {
        $this->title = trim((string) preg_replace('/\s+/u', ' ', $title));
        if ($this->title === '') {
            throw new InvalidArgumentException('A section needs a non-empty title.');
        }
    }

    public function toMarkdown(): string
    {
        $lines = ['## '.$this->title, ''];
        foreach ($this->links as $link) {
            $lines[] = $link->toMarkdown();
        }

        return implode("\n", $lines);
    }
}
