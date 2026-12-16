<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Contracts;

use LazyAnts\AgentReady\Llms\Section;

/**
 * Implement this on a class to add sections to /llms.txt from your own data,
 * for example the top categories of a catalog. List the class in
 * `agent-ready.llms.providers`; it is resolved through the container.
 */
interface ProvidesLlmsSections
{
    /**
     * @return iterable<Section>
     */
    public function llmsSections(): iterable;
}
