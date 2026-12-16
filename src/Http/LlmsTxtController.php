<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Http;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use LazyAnts\AgentReady\Contracts\ProvidesLlmsSections;
use LazyAnts\AgentReady\Exceptions\InvalidConfiguration;
use LazyAnts\AgentReady\Llms\Link;
use LazyAnts\AgentReady\Llms\LlmsTxtBuilder;
use LazyAnts\AgentReady\Llms\Section;
use Symfony\Component\HttpFoundation\Response;

final class LlmsTxtController
{
    public function __construct(
        private readonly Repository $config,
        private readonly Container $container,
        private readonly LlmsTxtBuilder $builder,
    ) {}

    public function __invoke(Request $request): Response
    {
        $body = $this->builder->build(
            $this->stringOrNull('agent-ready.store.name') ?? '',
            $this->stringOrNull('agent-ready.store.summary'),
            $this->sections(),
        );

        $response = new Response($body, 200, [
            'Content-Type' => $this->stringOrNull('agent-ready.llms.content_type') ?? 'text/plain; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPublic();
        $maxAge = $this->config->get('agent-ready.llms.max_age', 3600);
        $response->setMaxAge(is_numeric($maxAge) ? max(0, (int) $maxAge) : 3600);
        $response->setEtag(sha1($body));
        $response->isNotModified($request);

        return $response;
    }

    /**
     * @return list<Section>
     */
    private function sections(): array
    {
        $sections = [];

        $static = $this->config->get('agent-ready.llms.sections', []);
        if (! is_array($static)) {
            throw InvalidConfiguration::because('llms.sections', 'must be an array');
        }
        foreach ($static as $index => $definition) {
            $sections[] = $this->sectionFromArray($definition, "llms.sections.$index");
        }

        $providers = $this->config->get('agent-ready.llms.providers', []);
        if (! is_array($providers)) {
            throw InvalidConfiguration::because('llms.providers', 'must be an array of class names');
        }
        foreach ($providers as $class) {
            if (! is_string($class) || ! is_a($class, ProvidesLlmsSections::class, true)) {
                throw InvalidConfiguration::because('llms.providers', sprintf('%s must implement %s', is_string($class) ? $class : get_debug_type($class), ProvidesLlmsSections::class));
            }
            /** @var ProvidesLlmsSections $provider */
            $provider = $this->container->make($class);
            foreach ($provider->llmsSections() as $section) {
                $sections[] = $section;
            }
        }

        // Sections marked optional go last, as the llms.txt convention expects.
        usort($sections, static fn (Section $a, Section $b): int => $a->optional <=> $b->optional);

        return $sections;
    }

    private function sectionFromArray(mixed $definition, string $key): Section
    {
        if (! is_array($definition) || ! is_string($definition['title'] ?? null) || ! is_array($definition['links'] ?? null)) {
            throw InvalidConfiguration::because($key, 'needs a string "title" and an array "links"');
        }

        $links = [];
        foreach ($definition['links'] as $i => $link) {
            if (! is_array($link) || ! is_string($link['title'] ?? null) || ! is_string($link['url'] ?? null)) {
                throw InvalidConfiguration::because("$key.links.$i", 'needs string "title" and "url"');
            }
            $description = $link['description'] ?? null;
            try {
                $links[] = new Link($link['title'], $link['url'], is_string($description) ? $description : null);
            } catch (\InvalidArgumentException $e) {
                throw InvalidConfiguration::because("$key.links.$i", $e->getMessage());
            }
        }

        try {
            return new Section($definition['title'], $links, (bool) ($definition['optional'] ?? false));
        } catch (\InvalidArgumentException $e) {
            throw InvalidConfiguration::because($key, $e->getMessage());
        }
    }

    private function stringOrNull(string $key): ?string
    {
        $value = $this->config->get($key);

        return is_string($value) ? $value : null;
    }
}
