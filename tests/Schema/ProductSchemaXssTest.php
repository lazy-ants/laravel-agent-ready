<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Schema;

use LazyAnts\AgentReady\Schema\Offer;
use LazyAnts\AgentReady\Schema\ProductSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProductSchemaXssTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function hostileStrings(): iterable
    {
        yield 'closing script tag' => ['</script><script>alert(1)</script>'];
        yield 'uppercase closing tag' => ['</SCRIPT><img src=x onerror=alert(1)>'];
        yield 'html comment open' => ['<!-- <script>'];
        yield 'cdata end' => [']]>'];
        yield 'ampersand entity' => ['&lt;script&gt;'];
        yield 'single quote' => ["' onmouseover='alert(1)"];
        yield 'double quote' => ['" onmouseover="alert(1)'];
        yield 'blade echo' => ['{{ $secret }}'];
        yield 'blade raw echo' => ['{!! system("id") !!}'];
        yield 'blade directive' => ['@php echo 1; @endphp'];
        yield 'line separator' => ["a\u{2028}b\u{2029}c"];
        yield 'backslash' => ['a\\"</script>'];
    }

    #[Test]
    #[DataProvider('hostileStrings')]
    public function the_script_tag_cannot_be_broken_out_of(string $hostile): void
    {
        $tag = (new ProductSchema(
            name: $hostile,
            offers: new Offer('1', 'EUR'),
            description: $hostile,
            sku: $hostile,
            brand: $hostile,
        ))->toScriptTag();

        $inner = substr($tag, strlen('<script type="application/ld+json">'), -strlen('</script>'));

        self::assertStringNotContainsString('<', $inner);
        self::assertStringNotContainsString('>', $inner);
        self::assertStringNotContainsString('&', $inner);
        self::assertStringNotContainsString("'", $inner);
        self::assertSame(1, substr_count(strtolower($tag), '</script'));
        self::assertSame(1, substr_count(strtolower($tag), '<script'));
    }

    #[Test]
    #[DataProvider('hostileStrings')]
    public function the_original_text_survives_a_json_round_trip(string $hostile): void
    {
        $tag = (new ProductSchema($hostile, new Offer('1', 'EUR')))->toScriptTag();
        $inner = substr($tag, strlen('<script type="application/ld+json">'), -strlen('</script>'));

        $decoded = json_decode($inner, true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($decoded);
        self::assertSame(trim($hostile), data_get($decoded, 'name'));
    }
}
