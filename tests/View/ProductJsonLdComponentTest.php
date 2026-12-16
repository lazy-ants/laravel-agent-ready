<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use LazyAnts\AgentReady\Contracts\ProvidesProductSchema;
use LazyAnts\AgentReady\Schema\Offer;
use LazyAnts\AgentReady\Schema\ProductSchema;
use LazyAnts\AgentReady\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class ProductJsonLdComponentTest extends TestCase
{
    #[Test]
    public function it_renders_a_script_tag_for_a_schema_object(): void
    {
        $html = Blade::render('<x-agent-ready::product-jsonld :product="$product" />', [
            'product' => new ProductSchema('Hammer', new Offer('19.99', 'EUR')),
        ]);

        self::assertStringStartsWith('<script type="application/ld+json">', trim($html));
        self::assertStringContainsString('"name":"Hammer"', $html);
        self::assertStringContainsString('"price":"19.99"', $html);
    }

    #[Test]
    public function it_accepts_any_object_that_provides_a_schema(): void
    {
        $model = new class implements ProvidesProductSchema
        {
            public function productSchema(): ProductSchema
            {
                return new ProductSchema('From model', new Offer('1', 'USD'));
            }
        };

        $html = Blade::render('<x-agent-ready::product-jsonld :product="$product" />', ['product' => $model]);

        self::assertStringContainsString('"name":"From model"', $html);
    }

    #[Test]
    public function hostile_values_stay_inside_the_script_element_and_are_not_blade_compiled(): void
    {
        $product = new ProductSchema('</script><script>alert(1)</script> {{ 1 + 1 }} {!! "x" !!}', new Offer('1', 'EUR'));

        $html = Blade::render('<x-agent-ready::product-jsonld :product="$product" />', ['product' => $product]);

        self::assertSame(1, substr_count($html, '</script>'));
        self::assertStringNotContainsString('<script>alert', $html);
        self::assertStringContainsString('{{ 1 + 1 }}', $html);
        self::assertStringNotContainsString(' 2 ', $html);
    }

    #[Test]
    public function an_invalid_product_fails_loudly_instead_of_printing_bad_markup(): void
    {
        $model = new class implements ProvidesProductSchema
        {
            public function productSchema(): ProductSchema
            {
                return new ProductSchema('', new Offer('1', 'EUR'));
            }
        };

        // Laravel wraps exceptions thrown while rendering a view; the original message is kept.
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Invalid product schema field "name"');

        Blade::render('<x-agent-ready::product-jsonld :product="$product" />', ['product' => $model]);
    }
}
