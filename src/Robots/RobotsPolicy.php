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
        $shared = $this->sharedRules($existing);

        $groups = [];
        foreach ($this->retrievalAgents as $agent) {
            $groups[] = $this->group($agent, true, $declared, $shared);
        }
        foreach ($this->trainingAgents as $agent) {
            $groups[] = $this->group($agent, $this->allowTraining, $declared, $shared);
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
     * @param  list<string>  $shared
     */
    private function group(string $agent, bool $allow, array $declared, array $shared): ?string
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

        return implode("\n", array_unique([...$lines, ...$shared]));
    }

    /**
     * The rules that $robots has for every agent. A crawler that finds a group with its own name ignores
     * "User-agent: *" (RFC 9309, section 2.2.1), so a new group has to repeat these rules or it would open
     * the paths they close.
     *
     * A block of the whole site is left out: the agents that get these rules are the ones the policy allows.
     *
     * @return list<string>
     */
    private function sharedRules(string $robots): array
    {
        $rules = [];
        $forEverybody = false;
        $namingAgents = false;
        foreach (self::lines($robots) as $line) {
            if (preg_match('/^\s*(user-agent|allow|disallow)\s*:\s*(\S+)?/i', $line, $m) !== 1) {
                continue;
            }
            $value = $m[2] ?? '';

            if (strtolower($m[1]) === 'user-agent') {
                // Consecutive user-agent lines share one group.
                $forEverybody = ($namingAgents && $forEverybody) || $value === '*';
                $namingAgents = true;

                continue;
            }

            $namingAgents = false;
            $allows = strtolower($m[1]) === 'allow';
            if (! $forEverybody || $value === '' || $value === '/' || $value === '/*'
                || ($allows && in_array($value, $this->disallowPaths, true))) {
                continue;
            }
            $rules[] = ($allows ? 'Allow: ' : 'Disallow: ').$value;
        }

        return $rules;
    }

    /**
     * @return list<string> The lines without comments and without a leading byte order mark.
     */
    private static function lines(string $robots): array
    {
        $lines = explode("\n", (string) preg_replace('/^\xEF\xBB\xBF/', '', $robots));

        return array_map(static fn (string $line): string => explode('#', $line, 2)[0], $lines);
    }

    /**
     * @return array<string, true>
     */
    private static function declaredAgents(string $robots): array
    {
        $agents = [];
        foreach (self::lines($robots) as $line) {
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
