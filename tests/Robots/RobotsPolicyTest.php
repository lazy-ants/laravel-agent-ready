<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Robots;

use InvalidArgumentException;
use LazyAnts\AgentReady\Robots\RobotsPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RobotsPolicyTest extends TestCase
{
    #[Test]
    public function it_allows_retrieval_agents_and_blocks_training_agents_by_default(): void
    {
        $text = (new RobotsPolicy)->merge();

        self::assertStringContainsString("User-agent: ChatGPT-User\nAllow: /", $text);
        self::assertStringContainsString("User-agent: OAI-SearchBot\nAllow: /", $text);
        self::assertStringContainsString("User-agent: PerplexityBot\nAllow: /", $text);
        foreach (['GPTBot', 'Google-Extended', 'CCBot', 'Applebot-Extended', 'Bytespider'] as $agent) {
            self::assertStringContainsString("User-agent: $agent\nDisallow: /\n", $text."\n");
        }
    }

    #[Test]
    public function it_only_names_the_agents_it_was_given(): void
    {
        $text = (new RobotsPolicy(['A-Bot'], ['B-Bot']))->merge();

        preg_match_all('/^User-agent: (.+)$/m', $text, $matches);

        self::assertSame(['A-Bot', 'B-Bot'], $matches[1]);
    }

    #[Test]
    public function it_can_allow_training_agents(): void
    {
        $text = (new RobotsPolicy(trainingAgents: ['GPTBot'], allowTraining: true))->merge();

        self::assertStringContainsString("User-agent: GPTBot\nAllow: /", $text);
        self::assertStringNotContainsString('Disallow: /'."\n", $text);
    }

    #[Test]
    public function it_keeps_private_paths_away_from_allowed_agents(): void
    {
        $text = (new RobotsPolicy(['ChatGPT-User'], [], false, ['/cart', '/checkout']))->merge();

        self::assertSame("User-agent: ChatGPT-User\nAllow: /\nDisallow: /cart\nDisallow: /checkout\n", $text);
    }

    #[Test]
    public function it_does_not_repeat_paths_for_fully_blocked_agents(): void
    {
        $text = (new RobotsPolicy([], ['GPTBot'], false, ['/cart']))->merge();

        self::assertSame("User-agent: GPTBot\nDisallow: /\n", $text);
    }

    #[Test]
    public function it_appends_to_an_existing_file_and_keeps_it_unchanged(): void
    {
        $existing = "User-agent: *\nDisallow: /admin\n";

        $text = (new RobotsPolicy(['ChatGPT-User'], []))->merge($existing);

        self::assertStringStartsWith($existing."\n", $text);
        self::assertStringEndsWith("User-agent: ChatGPT-User\nAllow: /\nDisallow: /admin\n", $text);
    }

    #[Test]
    public function an_agent_the_site_already_declares_keeps_its_own_rules(): void
    {
        $existing = "User-agent: gptbot\nDisallow: /private\n";

        $text = (new RobotsPolicy([], ['GPTBot', 'CCBot']))->merge($existing);

        self::assertSame(1, substr_count(strtolower($text), 'user-agent: gptbot'));
        self::assertStringContainsString('Disallow: /private', $text);
        self::assertStringContainsString("User-agent: CCBot\nDisallow: /", $text);
    }

    #[Test]
    public function it_treats_crlf_input_like_lf(): void
    {
        $text = (new RobotsPolicy([], ['GPTBot']))->merge("User-agent: GPTBot\r\nDisallow: /x\r\n");

        self::assertSame("User-agent: GPTBot\nDisallow: /x\n", $text);
    }

    #[Test]
    public function it_adds_the_sitemap_line_once(): void
    {
        $policy = new RobotsPolicy([], [], false, [], 'https://acme.test/sitemap.xml');

        self::assertSame("Sitemap: https://acme.test/sitemap.xml\n", $policy->merge());
        self::assertSame(
            "Sitemap: https://acme.test/sitemap.xml\n",
            $policy->merge("Sitemap: https://acme.test/sitemap.xml\n"),
        );
    }

    #[Test]
    public function merging_is_idempotent(): void
    {
        $policy = new RobotsPolicy(sitemapUrl: 'https://acme.test/sitemap.xml', disallowPaths: ['/cart']);
        $once = $policy->merge("User-agent: *\nDisallow: /admin\n");

        self::assertSame($once, $policy->merge($once));
    }

    #[Test]
    public function an_empty_policy_and_empty_file_give_an_empty_result(): void
    {
        self::assertSame('', (new RobotsPolicy([], []))->merge());
    }

    #[Test]
    public function it_reads_the_configuration_array(): void
    {
        $policy = RobotsPolicy::fromConfig([
            'retrieval_agents' => ['A-Bot'],
            'training_agents' => ['B-Bot'],
            'allow_training' => true,
            'disallow_paths' => ['/cart'],
            'sitemap' => 'https://acme.test/sitemap.xml',
        ]);

        self::assertSame(['A-Bot'], $policy->retrievalAgents);
        self::assertSame(['B-Bot'], $policy->trainingAgents);
        self::assertTrue($policy->allowTraining);
        self::assertSame(['/cart'], $policy->disallowPaths);
        self::assertSame('https://acme.test/sitemap.xml', $policy->sitemapUrl);
    }

    #[Test]
    public function configuration_defaults_match_the_constants(): void
    {
        $policy = RobotsPolicy::fromConfig([]);

        self::assertSame(RobotsPolicy::DEFAULT_RETRIEVAL_AGENTS, $policy->retrievalAgents);
        self::assertSame(RobotsPolicy::DEFAULT_TRAINING_AGENTS, $policy->trainingAgents);
        self::assertFalse($policy->allowTraining);
        self::assertNull($policy->sitemapUrl);
    }

    #[Test]
    public function an_empty_sitemap_setting_means_none(): void
    {
        self::assertNull(RobotsPolicy::fromConfig(['sitemap' => ''])->sitemapUrl);
    }

    #[Test]
    public function only_a_literal_true_enables_training(): void
    {
        self::assertFalse(RobotsPolicy::fromConfig(['allow_training' => 'yes'])->allowTraining);
        self::assertFalse(RobotsPolicy::fromConfig(['allow_training' => 1])->allowTraining);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidConfigs(): iterable
    {
        yield 'agents not an array' => [['retrieval_agents' => 'GPTBot']];
        yield 'agent not a string' => [['training_agents' => [1]]];
        yield 'agent with newline' => [['training_agents' => ["Bot\nDisallow: /"]]];
        yield 'agent with space' => [['retrieval_agents' => ['My Bot']]];
        yield 'agent with colon' => [['retrieval_agents' => ['a:b']]];
        yield 'empty agent' => [['retrieval_agents' => ['']]];
        yield 'path without slash' => [['disallow_paths' => ['cart']]];
        yield 'path with newline' => [['disallow_paths' => ["/a\nAllow: /"]]];
        yield 'path with trailing newline' => [['disallow_paths' => ["/cart\n"]]];
        yield 'agent with trailing newline' => [['training_agents' => ["GPTBot\n"]]];
        yield 'path with space' => [['disallow_paths' => ['/a b']]];
        yield 'relative sitemap' => [['sitemap' => '/sitemap.xml']];
        yield 'sitemap javascript' => [['sitemap' => 'javascript:alert(1)']];
        yield 'sitemap with newline' => [['sitemap' => "https://a.test/s.xml\nUser-agent: *"]];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    #[Test]
    #[DataProvider('invalidConfigs')]
    public function it_rejects_invalid_configuration(array $config): void
    {
        $this->expectException(InvalidArgumentException::class);

        RobotsPolicy::fromConfig($config);
    }

    /**
     * A crawler obeys the group that names it and ignores "User-agent: *" (RFC 9309, section 2.2.1).
     */
    #[Test]
    public function an_allowed_agent_keeps_the_rules_the_site_has_for_everybody(): void
    {
        $existing = "User-agent: *\nDisallow: /admin # staff\nAllow: /admin/help\nCrawl-delay: 5\n\nDisallow: /cart\nDisallow:\n";

        $text = (new RobotsPolicy(['A-Bot'], ['B-Bot'], false, ['/cart']))->merge($existing);

        self::assertStringEndsWith(
            "User-agent: A-Bot\nAllow: /\nDisallow: /cart\nDisallow: /admin\nAllow: /admin/help\n\nUser-agent: B-Bot\nDisallow: /\n",
            $text,
        );
    }

    #[Test]
    public function rules_of_other_agents_are_not_copied(): void
    {
        $existing = "User-agent: OtherBot\nDisallow: /other\n\nuser-agent: *\nuser-agent: ThirdBot\ndisallow: /shared\n\nUser-agent: LastBot\nDisallow: /last\n";

        $text = (new RobotsPolicy(['A-Bot'], []))->merge($existing);

        self::assertStringEndsWith("User-agent: A-Bot\nAllow: /\nDisallow: /shared\n", $text);
    }

    #[Test]
    public function every_group_for_everybody_counts(): void
    {
        $existing = "User-agent: *\nDisallow: /a\n\nUser-agent: X\nDisallow: /x\n\nUser-agent: *\nDisallow: /b\n";

        $text = (new RobotsPolicy(['A-Bot'], []))->merge($existing);

        self::assertStringEndsWith("User-agent: A-Bot\nAllow: /\nDisallow: /a\nDisallow: /b\n", $text);
    }

    #[Test]
    public function a_block_of_the_whole_site_does_not_cancel_the_policy(): void
    {
        $text = (new RobotsPolicy(['A-Bot'], []))->merge("User-agent: *\nDisallow: /\nAllow: /shop\nDisallow: /shop/private\n");

        self::assertStringEndsWith("User-agent: A-Bot\nAllow: /\nAllow: /shop\nDisallow: /shop/private\n", $text);
    }

    #[Test]
    public function a_configured_path_wins_over_an_allow_rule_for_everybody(): void
    {
        $text = (new RobotsPolicy(['A-Bot'], [], false, ['/cart']))->merge("User-agent: *\nAllow: /cart\n");

        self::assertStringEndsWith("User-agent: A-Bot\nAllow: /\nDisallow: /cart\n", $text);
    }

    #[Test]
    public function a_byte_order_mark_does_not_hide_the_first_group(): void
    {
        $text = (new RobotsPolicy(['A-Bot'], []))->merge("\u{FEFF}User-agent: *\nDisallow: /admin\n");

        self::assertStringEndsWith("User-agent: A-Bot\nAllow: /\nDisallow: /admin\n", $text);
    }
}
