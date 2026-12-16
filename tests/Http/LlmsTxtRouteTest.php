<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Http;

use Illuminate\Support\Facades\Route;
use LazyAnts\AgentReady\Contracts\ProvidesLlmsSections;
use LazyAnts\AgentReady\Exceptions\InvalidConfiguration;
use LazyAnts\AgentReady\Llms\Link;
use LazyAnts\AgentReady\Llms\Section;
use LazyAnts\AgentReady\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use stdClass;

final class LlmsTxtRouteTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('agent-ready.store.name', 'Acme Shop');
        $app['config']->set('agent-ready.store.summary', 'Tools for makers.');
        $app['config']->set('agent-ready.llms.sections', [
            ['title' => 'Policies', 'links' => [
                ['title' => 'Returns', 'url' => 'https://acme.test/returns', 'description' => '30 days'],
            ]],
        ]);
        $app['config']->set('agent-ready.llms.providers', [CatalogProvider::class]);
    }

    #[Test]
    public function it_serves_llms_txt_with_static_sections_before_providers(): void
    {
        $response = $this->get('/llms.txt');

        $response->assertOk();
        self::assertSame(<<<'MD'
        # Acme Shop

        > Tools for makers.

        ## Policies

        - [Returns](https://acme.test/returns): 30 days

        ## Catalog

        - [Hammers](https://acme.test/hammers)

        ## Optional

        - [Blog](https://acme.test/blog)

        MD, $response->getContent());
    }

    #[Test]
    public function it_sends_content_type_cache_and_sniffing_headers(): void
    {
        $response = $this->get('/llms.txt');

        self::assertSame('text/plain; charset=utf-8', $response->headers->get('Content-Type'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('max-age=3600', (string) $response->headers->get('Cache-Control'));
    }

    #[Test]
    public function it_sets_a_strong_etag_that_changes_with_the_content(): void
    {
        $first = $this->get('/llms.txt')->headers->get('ETag');
        config(['agent-ready.store.summary' => 'Different.']);
        $second = $this->get('/llms.txt')->headers->get('ETag');

        self::assertMatchesRegularExpression('/^"[0-9a-f]{40}"$/', (string) $first);
        self::assertNotSame($first, $second);
    }

    #[Test]
    public function it_answers_304_when_the_etag_matches(): void
    {
        $etag = (string) $this->get('/llms.txt')->headers->get('ETag');

        $response = $this->get('/llms.txt', ['If-None-Match' => $etag]);

        $response->assertStatus(304);
        self::assertSame('', (string) $response->getContent());
    }

    #[Test]
    public function it_answers_200_when_the_etag_is_stale(): void
    {
        $this->get('/llms.txt', ['If-None-Match' => '"stale"'])->assertOk();
    }

    #[Test]
    public function the_max_age_is_configurable_and_never_negative(): void
    {
        config(['agent-ready.llms.max_age' => 60]);
        self::assertStringContainsString('max-age=60', (string) $this->get('/llms.txt')->headers->get('Cache-Control'));

        config(['agent-ready.llms.max_age' => -5]);
        self::assertStringContainsString('max-age=0', (string) $this->get('/llms.txt')->headers->get('Cache-Control'));
    }

    #[Test]
    public function the_route_is_named(): void
    {
        self::assertTrue(Route::has('agent-ready.llms'));
        self::assertSame(url('/llms.txt'), route('agent-ready.llms'));
    }

    #[Test]
    public function it_rejects_a_provider_that_does_not_implement_the_contract(): void
    {
        config(['agent-ready.llms.providers' => [stdClass::class]]);
        $this->withoutExceptionHandling();
        $this->expectException(InvalidConfiguration::class);
        $this->expectExceptionMessage('llms.providers');

        $this->get('/llms.txt');
    }

    #[Test]
    public function it_rejects_a_malformed_static_section(): void
    {
        config(['agent-ready.llms.sections' => [['links' => []]]]);
        $this->withoutExceptionHandling();
        $this->expectException(InvalidConfiguration::class);
        $this->expectExceptionMessage('llms.sections.0');

        $this->get('/llms.txt');
    }

    #[Test]
    public function it_reports_the_exact_link_that_is_invalid(): void
    {
        config(['agent-ready.llms.sections' => [['title' => 'X', 'links' => [['title' => 'ok', 'url' => 'https://a.test/'], ['title' => 'bad', 'url' => '/relative']]]]]);
        $this->withoutExceptionHandling();
        $this->expectException(InvalidConfiguration::class);
        $this->expectExceptionMessage('llms.sections.0.links.1');

        $this->get('/llms.txt');
    }

    #[Test]
    public function it_rejects_a_link_without_a_url(): void
    {
        config(['agent-ready.llms.sections' => [['title' => 'X', 'links' => [['title' => 'only title']]]]]);
        $this->withoutExceptionHandling();
        $this->expectException(InvalidConfiguration::class);

        $this->get('/llms.txt');
    }
}

final class CatalogProvider implements ProvidesLlmsSections
{
    public function llmsSections(): iterable
    {
        yield new Section('Optional', [new Link('Blog', 'https://acme.test/blog')], true);
        yield new Section('Catalog', [new Link('Hammers', 'https://acme.test/hammers')]);
    }
}
