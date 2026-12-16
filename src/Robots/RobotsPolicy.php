<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Robots;

use InvalidArgumentException;

/**
 * Renders robots.txt groups for AI crawlers and merges them into an existing file.
 *
 * Robots rules are advisory: well-behaved crawlers honour them, others may not.
 * The default agent lists are examples taken from public vendor documentation at
 * the time of writing. They are not exhaustive and vendors rename or add agents,
 * so review them against the current documentation before relying on them.
 */
final readonly class RobotsPolicy
{
    public const DEFAULT_RETRIEVAL_AGENTS = ['ChatGPT-User', 'OAI-SearchBot', 'PerplexityBot'];

    public const DEFAULT_TRAINING_AGENTS = ['GPTBot', 'Google-Extended', 'CCBot', 'Applebot-Extended', 'Bytespider'];

    /**
     * @param  list<string>  $retrievalAgents  Agents that fetch pages to answer a user's request; allowed.
     * @param  list<string>  $trainingAgents  Agents that collect data for model training; allowed or blocked by $allowTraining.
     * @param  list<string>  $disallowPaths  Paths kept away from every agent listed here (cart, checkout, account pages).
     */
    public function __construct(
        public array $retrievalAgents = self::DEFAULT_RETRIEVAL_AGENTS,
        public array $trainingAgents = self::DEFAULT_TRAINING_AGENTS,
        public bool $allowTraining = false,
        public array $disallowPaths = [],
        public ?string $sitemapUrl = null,
    ) {
        foreach ([...$retrievalAgents, ...$trainingAgents] as $agent) {
            if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/D', $agent) !== 1) {
                throw new InvalidArgumentException(sprintf('"%s" is not a valid robots.txt user-agent token.', $agent));
            }
        }
        foreach ($disallowPaths as $path) {
            if (preg_match('#^/[^\s]*$#D', $path) !== 1) {
                throw new InvalidArgumentException(sprintf('Disallowed path "%s" must start with "/" and contain no whitespace.', $path));
            }
        }
        if ($sitemapUrl !== null) {
            $parts = parse_url($sitemapUrl);
            if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
                || ($parts['host'] ?? '') === '' || preg_match('/\s/', $sitemapUrl) === 1) {
                throw new InvalidArgumentException(sprintf('"%s" is not an absolute http(s) sitemap URL.', $sitemapUrl));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $config  The `agent-ready.robots` array.
     */
    public static function fromConfig(array $config): self
    {
        return new self(
            retrievalAgents: self::stringList($config['retrieval_agents'] ?? self::DEFAULT_RETRIEVAL_AGENTS, 'retrieval_agents'),
            trainingAgents: self::stringList($config['training_agents'] ?? self::DEFAULT_TRAINING_AGENTS, 'training_agents'),
            allowTraining: ($config['allow_training'] ?? false) === true,
            disallowPaths: self::stringList($config['disallow_paths'] ?? [], 'disallow_paths'),
            sitemapUrl: is_string($config['sitemap'] ?? null) && $config['sitemap'] !== '' ? $config['sitemap'] : null,
        );
    }

    /**
     * Returns $existing plus the AI crawler groups that it does not already define.
     * An agent that the existing file mentions keeps the site owner's own rules.
     */
    public function merge(string $existing = ''): string
    {
        $existing = str_replace("\r\n", "\n", $existing);
        $declared = self::declaredAgents($existing);

        $groups = [];
        foreach ($this->retrievalAgents as $agent) {
            $groups[] = $this->group($agent, true, $declared);
        }
        foreach ($this->trainingAgents as $agent) {
            $groups[] = $this->group($agent, $this->allowTraining, $declared);
        }
        $groups = array_values(array_filter($groups));

        $parts = [];
        if (trim($existing) !== '') {
            $parts[] = rtrim($existing, "\n");
        }
        array_push($parts, ...$groups);

        if ($this->sitemapUrl !== null && ! self::hasSitemap($existing, $this->sitemapUrl)) {
            $parts[] = 'Sitemap: '.$this->sitemapUrl;
        }

        return $parts === [] ? '' : implode("\n\n", $parts)."\n";
    }

    /**
     * @param  array<string, true>  $declared
     */
    private function group(string $agent, bool $allow, array $declared): ?string
    {
        if (isset($declared[strtolower($agent)])) {
            return null;
        }

        $lines = ['User-agent: '.$agent];
        if (! $allow) {
            $lines[] = 'Disallow: /';

            return implode("\n", $lines);
        }

        $lines[] = 'Allow: /';
        foreach ($this->disallowPaths as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, true>
     */
    private static function declaredAgents(string $robots): array
    {
        $agents = [];
        foreach (explode("\n", $robots) as $line) {
            if (preg_match('/^\s*user-agent\s*:\s*(\S+)/i', $line, $m) === 1) {
                $agents[strtolower($m[1])] = true;
            }
        }

        return $agents;
    }

    private static function hasSitemap(string $robots, string $url): bool
    {
        foreach (explode("\n", $robots) as $line) {
            if (preg_match('/^\s*sitemap\s*:\s*(\S+)/i', $line, $m) === 1 && $m[1] === $url) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value, string $key): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException(sprintf('robots.%s must be an array of strings.', $key));
        }
        $list = [];
        foreach ($value as $item) {
            if (! is_string($item)) {
                throw new InvalidArgumentException(sprintf('robots.%s must contain only strings.', $key));
            }
            $list[] = $item;
        }

        return $list;
    }
}
