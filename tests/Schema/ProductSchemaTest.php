<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Schema;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;
use LazyAnts\AgentReady\Schema\AggregateRating;
use LazyAnts\AgentReady\Schema\Offer;
use LazyAnts\AgentReady\Schema\ProductSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProductSchemaTest extends TestCase
{
    private function offer(): Offer
    {
        return new Offer('19.99', 'EUR');
    }

    #[Test]
    public function a_full_product_serialises_every_field(): void
    {
        $product = new ProductSchema(
            name: 'Claw hammer',
            offers: $this->offer(),
            description: 'A 500 g hammer.',
            sku: 'HAM-500',
            gtin: '4006381333931',
            mpn: 'H500',
            brand: 'Acme',
            images: ['https://acme.test/a.jpg', 'https://acme.test/b.jpg'],
            url: 'https://acme.test/hammer',
            rating: new AggregateRating(4.5, 10),
        );

        $data = $product->toArray();

        self::assertSame('https://schema.org', $data['@context']);
        self::assertSame('Product', $data['@type']);
        self::assertSame('Claw hammer', $data['name']);
        self::assertSame('A 500 g hammer.', $data['description']);
        self::assertSame(['https://acme.test/a.jpg', 'https://acme.test/b.jpg'], $data['image']);
        self::assertSame('HAM-500', $data['sku']);
        self::assertSame('4006381333931', $data['gtin13']);
        self::assertSame('H500', $data['mpn']);
        self::assertSame(['@type' => 'Brand', 'name' => 'Acme'], $data['brand']);
        self::assertSame('https://acme.test/hammer', $data['url']);
        self::assertIsArray($data['offers']);
        self::assertSame('Offer', $data['offers']['@type'] ?? null);
        self::assertIsArray($data['aggregateRating']);
        self::assertSame(10, $data['aggregateRating']['reviewCount'] ?? null);
    }

    #[Test]
    public function optional_fields_are_left_out_not_emitted_empty(): void
    {
        $data = (new ProductSchema('Thing', $this->offer()))->toArray();

        self::assertSame(['@context', '@type', 'name', 'offers'], array_keys($data));
    }

    #[Test]
    public function one_offer_is_an_object_and_several_are_a_list(): void
    {
        $single = (new ProductSchema('A', $this->offer()))->toArray();
        $several = (new ProductSchema('A', [$this->offer(), new Offer('5', 'USD')]))->toArray();

        self::assertArrayHasKey('@type', (array) $single['offers']);
        self::assertIsList($several['offers']);
        self::assertCount(2, (array) $several['offers']);
    }

    #[Test]
    #[DataProvider('gtinProperties')]
    public function the_gtin_property_follows_its_length(string $gtin, string $property): void
    {
        $data = (new ProductSchema('A', $this->offer(), gtin: $gtin))->toArray();

        self::assertArrayHasKey($property, $data);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function gtinProperties(): iterable
    {
        yield 'gtin-8' => ['96385074', 'gtin8'];
        yield 'gtin-12' => ['036000291452', 'gtin12'];
        yield 'gtin-13' => ['4006381333931', 'gtin13'];
        yield 'gtin-14' => ['10012345678902', 'gtin14'];
    }

    #[Test]
    public function a_blank_gtin_is_treated_as_absent(): void
    {
        self::assertNull((new ProductSchema('A', $this->offer(), gtin: '  '))->gtin);
    }

    #[Test]
    public function an_invalid_gtin_is_rejected(): void
    {
        $this->expectException(InvalidProductSchema::class);

        new ProductSchema('A', $this->offer(), gtin: '4006381333932');
    }

    #[Test]
    public function text_is_trimmed(): void
    {
        $product = new ProductSchema("  Hammer \n", $this->offer(), "\n desc ");

        self::assertSame('Hammer', $product->name);
        self::assertSame('desc', $product->description);
    }

    #[Test]
    public function an_empty_description_is_dropped(): void
    {
        self::assertNull((new ProductSchema('A', $this->offer(), '   '))->description);
    }

    #[Test]
    public function descriptions_may_contain_newlines(): void
    {
        $product = new ProductSchema('A', $this->offer(), "line one\nline two");

        self::assertSame("line one\nline two", $product->description);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'empty name' => [['name' => '  ']];
        yield 'control character in name' => [['name' => "Ham\x00mer"]];
        yield 'escape character in sku' => [['sku' => "A\x1bB"]];
        yield 'invalid utf-8 in name' => [['name' => "Ham\xC3\x28mer"]];
        yield 'invalid utf-8 in description' => [['description' => "\xff"]];
        yield 'empty sku' => [['sku' => ' ']];
        yield 'empty brand' => [['brand' => '']];
        yield 'empty mpn' => [['mpn' => '']];
        yield 'no offers' => [['offers' => []]];
        yield 'non-offer entry' => [['offers' => ['19.99']]];
        yield 'non-string image' => [['images' => [42]]];
        yield 'relative image' => [['images' => ['/a.jpg']]];
        yield 'javascript image' => [['images' => ['javascript:alert(1)']]];
        yield 'data image' => [['images' => ['data:image/png;base64,AAAA']]];
        yield 'too many images' => [['images' => array_fill(0, 21, 'https://a.test/i.jpg')]];
        yield 'relative url' => [['url' => '/hammer']];
        yield 'url with quote' => [['url' => 'https://a.test/"onload="x']];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[Test]
    #[DataProvider('invalidInputs')]
    public function it_rejects_invalid_input(array $overrides): void
    {
        $this->expectException(InvalidProductSchema::class);

        $arguments = [...['name' => 'A', 'offers' => $this->offer()], ...$overrides];
        // @phpstan-ignore argument.type (the data provider deliberately passes malformed values)
        new ProductSchema(...$arguments);
    }

    #[Test]
    public function exactly_twenty_images_are_allowed(): void
    {
        $product = new ProductSchema('A', $this->offer(), images: array_fill(0, 20, 'https://a.test/i.jpg'));

        self::assertCount(20, $product->images);
    }

    #[Test]
    public function the_script_tag_wraps_valid_json(): void
    {
        $tag = (new ProductSchema('Hammer', $this->offer()))->toScriptTag();

        self::assertStringStartsWith('<script type="application/ld+json">', $tag);
        self::assertStringEndsWith('</script>', $tag);
        $json = substr($tag, strlen('<script type="application/ld+json">'), -strlen('</script>'));
        self::assertSame('Hammer', json_decode($json, true, 512, JSON_THROW_ON_ERROR) ? data_get(json_decode($json, true, 512, JSON_THROW_ON_ERROR), 'name') : null);
    }

    #[Test]
    public function the_json_keeps_slashes_and_unicode_readable(): void
    {
        $json = (new ProductSchema('Käse – 日本', $this->offer(), url: 'https://a.test/p/1'))->toJson();

        self::assertStringContainsString('"Käse – 日本"', $json);
        self::assertStringNotContainsString('\/', $json);
        self::assertStringContainsString('https://a.test/p/1', $json);
    }

    #[Test]
    public function the_price_stays_a_string_in_json(): void
    {
        self::assertStringContainsString('"price":"19.99"', (new ProductSchema('A', $this->offer()))->toJson());
    }
}
