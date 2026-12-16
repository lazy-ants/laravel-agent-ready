<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Llms;

use InvalidArgumentException;
use LazyAnts\AgentReady\Llms\Link;
use LazyAnts\AgentReady\Llms\LlmsTxtBuilder;
use LazyAnts\AgentReady\Llms\Section;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LlmsTxtBuilderTest extends TestCase
{
    #[Test]
    public function it_renders_name_summary_and_sections_in_order(): void
    {
        $text = (new LlmsTxtBuilder)->build('Acme Shop', 'Tools for makers.', [
            new Section('Catalog', [
                new Link('Hammers', 'https://acme.test/hammers', 'All hammers'),
                new Link('Saws', 'https://acme.test/saws'),
            ]),
            new Section('Policies', [new Link('Returns', 'https://acme.test/returns')]),
        ]);

        self::assertSame(<<<'MD'
        # Acme Shop

        > Tools for makers.

        ## Catalog

        - [Hammers](https://acme.test/hammers): All hammers
        - [Saws](https://acme.test/saws)

        ## Policies

        - [Returns](https://acme.test/returns)

        MD, $text);
    }

    #[Test]
    public function it_omits_the_summary_block_when_there_is_none(): void
    {
        self::assertSame("# Acme\n", (new LlmsTxtBuilder)->build('Acme', null, []));
        self::assertSame("# Acme\n", (new LlmsTxtBuilder)->build('Acme', "  \n ", []));
    }

    #[Test]
    public function it_keeps_multi_line_summaries_inside_one_blockquote(): void
    {
        $text = (new LlmsTxtBuilder)->build('Acme', "First line.\n\nSecond line.", []);

        self::assertSame("# Acme\n\n> First line.\n>\n> Second line.\n", $text);
    }

    #[Test]
    public function it_skips_sections_without_links(): void
    {
        $text = (new LlmsTxtBuilder)->build('Acme', null, [new Section('Empty', [])]);

        self::assertStringNotContainsString('Empty', $text);
    }

    #[Test]
    public function it_collapses_whitespace_in_the_name(): void
    {
        self::assertStringStartsWith("# Acme Shop\n", (new LlmsTxtBuilder)->build("  Acme \n Shop ", null, []));
    }

    #[Test]
    public function it_rejects_an_empty_name(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LlmsTxtBuilder)->build('   ', null, []);
    }

    #[Test]
    public function it_ends_with_exactly_one_newline(): void
    {
        $text = (new LlmsTxtBuilder)->build('Acme', 'x', [new Section('A', [new Link('b', 'https://a.test/')])]);

        self::assertStringEndsWith("\n", $text);
        self::assertStringEndsNotWith("\n\n", $text);
    }

    #[Test]
    public function links_escape_markdown_brackets_in_titles(): void
    {
        $link = new Link('Fix [it] \\ now', 'https://a.test/x');

        self::assertSame('- [Fix \\[it\\] \\\\ now](https://a.test/x)', $link->toMarkdown());
    }

    #[Test]
    public function links_flatten_newlines_in_title_and_description(): void
    {
        $link = new Link("Two\nlines", 'https://a.test/x', "desc\r\nwith   break");

        self::assertSame('- [Two lines](https://a.test/x): desc with break', $link->toMarkdown());
    }

    #[Test]
    public function links_treat_a_whitespace_only_description_as_missing(): void
    {
        self::assertNull((new Link('A', 'https://a.test/x', " \n "))->description);
    }

    #[Test]
    public function links_reject_an_empty_title(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Link(' ', 'https://a.test/x');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidUrls(): iterable
    {
        yield 'relative path' => ['/products/1'];
        yield 'javascript scheme' => ['javascript:alert(1)'];
        yield 'ftp scheme' => ['ftp://a.test/file'];
        yield 'no host' => ['https:///path'];
        yield 'contains space' => ['https://a.test/a b'];
        yield 'contains closing bracket' => ['https://a.test/a)b'];
        yield 'contains angle bracket' => ['https://a.test/<x>'];
        yield 'empty' => [''];
    }

    #[Test]
    #[DataProvider('invalidUrls')]
    public function links_reject_unsafe_urls(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Link('Title', $url);
    }

    #[Test]
    public function sections_reject_an_empty_title(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Section(' ', []);
    }

    #[Test]
    public function sections_keep_the_optional_flag(): void
    {
        self::assertTrue((new Section('Optional', [], true))->optional);
        self::assertFalse((new Section('Docs', []))->optional);
    }
}
