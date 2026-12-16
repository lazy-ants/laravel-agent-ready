<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

use JsonException;
use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;

/**
 * A validated schema.org Product with its offers, ready to embed as JSON-LD.
 *
 * It follows the public schema.org and Google product structured data
 * documentation. Passing validation does not guarantee a search engine or
 * agent will show a rich result.
 */
final readonly class ProductSchema
{
    private const MAX_IMAGES = 20;

    public string $name;

    public ?string $description;

    /** @var list<string> */
    public array $images;

    /** @var list<Offer> */
    public array $offers;

    public ?Gtin $gtin;

    /**
     * @param  Offer|array<mixed>  $offers  At least one Offer: a product without a price is not purchasable.
     * @param  array<mixed>  $images  Absolute image URLs. Entries are checked at runtime because callers are not always typed.
     */
    public function __construct(
        string $name,
        Offer|array $offers,
        ?string $description = null,
        public ?string $sku = null,
        ?string $gtin = null,
        public ?string $mpn = null,
        public ?string $brand = null,
        array $images = [],
        public ?string $url = null,
        public ?AggregateRating $rating = null,
    ) {
        $this->name = self::text($name, 'name', required: true);
        $this->description = $description === null ? null : (self::text($description, 'description') ?: null);

        foreach (['sku' => $sku, 'mpn' => $mpn, 'brand' => $brand] as $field => $value) {
            if ($value !== null) {
                self::text($value, $field, required: true);
            }
        }

        $this->gtin = $gtin === null || trim($gtin) === '' ? null : Gtin::from($gtin);

        $offers = $offers instanceof Offer ? [$offers] : array_values($offers);
        if ($offers === []) {
            throw InvalidProductSchema::field('offers', 'at least one offer is required');
        }
        $checked = [];
        foreach ($offers as $offer) {
            if (! $offer instanceof Offer) {
                throw InvalidProductSchema::field('offers', 'every entry must be an Offer');
            }
            $checked[] = $offer;
        }
        $this->offers = $checked;

        if (count($images) > self::MAX_IMAGES) {
            throw InvalidProductSchema::field('images', sprintf('at most %d images are allowed', self::MAX_IMAGES));
        }
        $urls = [];
        foreach ($images as $image) {
            if (! is_string($image)) {
                throw InvalidProductSchema::field('images', 'every entry must be a URL string');
            }
            Url::assertAbsolute($image, 'images');
            $urls[] = $image;
        }
        $this->images = $urls;

        if ($url !== null) {
            Url::assertAbsolute($url, 'url');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $this->name,
        ];

        if ($this->description !== null) {
            $data['description'] = $this->description;
        }
        if ($this->images !== []) {
            $data['image'] = $this->images;
        }
        if ($this->sku !== null) {
            $data['sku'] = $this->sku;
        }
        if ($this->gtin !== null) {
            $data[$this->gtin->property()] = $this->gtin->value;
        }
        if ($this->mpn !== null) {
            $data['mpn'] = $this->mpn;
        }
        if ($this->brand !== null) {
            $data['brand'] = ['@type' => 'Brand', 'name' => $this->brand];
        }
        if ($this->url !== null) {
            $data['url'] = $this->url;
        }

        $offers = array_map(static fn (Offer $offer): array => $offer->toArray(), $this->offers);
        $data['offers'] = count($offers) === 1 ? $offers[0] : $offers;

        if ($this->rating !== null) {
            $data['aggregateRating'] = $this->rating->toArray();
        }

        return $data;
    }

    /**
     * JSON that is safe to place inside a <script> element: <, >, &, ' and " are
     * written as \uXXXX escapes, so no value can close the tag or start a comment.
     */
    public function toJson(): string
    {
        try {
            return json_encode(
                $this->toArray(),
                JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            );
        } catch (JsonException $e) {
            throw InvalidProductSchema::field('json', $e->getMessage());
        }
    }

    public function toScriptTag(): string
    {
        return '<script type="application/ld+json">'.$this->toJson().'</script>';
    }

    private static function text(string $value, string $field, bool $required = false): string
    {
        if (! mb_check_encoding($value, 'UTF-8')) {
            throw InvalidProductSchema::field($field, 'is not valid UTF-8');
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1) {
            throw InvalidProductSchema::field($field, 'contains control characters');
        }
        $value = trim($value);
        if ($required && $value === '') {
            throw InvalidProductSchema::field($field, 'must not be empty');
        }

        return $value;
    }
}
