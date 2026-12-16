<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Llms;

use InvalidArgumentException;

/**
 * Renders the markdown layout described at https://llmstxt.org: an H1 name,
 * a blockquote summary and H2 sections that hold link lists.
 */
final class LlmsTxtBuilder
{
    /**
     * @param  iterable<Section>  $sections
     */
    public function build(string $name, ?string $summary, iterable $sections): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if ($name === '') {
            throw new InvalidArgumentException('The store name must not be empty.');
        }

        $blocks = ['# '.$name];

        $summary = $summary === null ? '' : trim($summary);
        if ($summary !== '') {
            $blocks[] = implode("\n", array_map(
                static fn (string $line): string => $line === '' ? '>' : '> '.$line,
                preg_split('/\R/u', $summary) ?: [],
            ));
        }

        foreach ($sections as $section) {
            if ($section->links === []) {
                continue;
            }
            $blocks[] = $section->toMarkdown();
        }

        return implode("\n\n", $blocks)."\n";
    }
}
