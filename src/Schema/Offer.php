<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

use DateTimeInterface;
use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;

final readonly class Offer
{
    /** The price as a plain decimal string such as "19.99", never a float. */
    public string $price;

    public string $priceCurrency;

    /**
     * @param  string|int|float  $price  Strings must already be plain decimals ("19.99"). Floats are rounded to two places, so pass a string for currencies with other precision.
     * @param  string  $currency  ISO 4217 alphabetic code, upper case.
     */
    public function __construct(
        string|int|float $price,
        string $currency,
        public Availability $availability = Availability::InStock,
        public ?string $url = null,
        public ?DateTimeInterface $priceValidUntil = null,
        public ?ItemCondition $condition = null,
        public ?ShippingDetails $shipping = null,
        public ?ReturnPolicy $returnPolicy = null,
    ) {
        $this->price = self::normalizePrice($price);

        if (preg_match('/^[A-Z]{3}$/D', $currency) !== 1) {
            throw InvalidProductSchema::field('offers.priceCurrency', sprintf('"%s" is not an upper-case ISO 4217 code such as "EUR"', $currency));
        }
        $this->priceCurrency = $currency;

        if ($url !== null) {
            Url::assertAbsolute($url, 'offers.url');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            '@type' => 'Offer',
            'price' => $this->price,
            'priceCurrency' => $this->priceCurrency,
            'availability' => $this->availability->url(),
        ];
        if ($this->url !== null) {
            $data['url'] = $this->url;
        }
        if ($this->priceValidUntil !== null) {
            $data['priceValidUntil'] = $this->priceValidUntil->format('Y-m-d');
        }
        if ($this->condition !== null) {
            $data['itemCondition'] = $this->condition->url();
        }
        if ($this->shipping !== null) {
            $data['shippingDetails'] = $this->shipping->toArray($this->priceCurrency);
        }
        if ($this->returnPolicy !== null) {
            $data['hasMerchantReturnPolicy'] = $this->returnPolicy->toArray();
        }

        return $data;
    }

    private static function normalizePrice(string|int|float $price): string
    {
        if (is_float($price)) {
            if (! is_finite($price)) {
                throw InvalidProductSchema::field('offers.price', 'must be a finite number');
            }
            $price = number_format($price, 2, '.', '');
        }
        $price = (string) $price;

        if (preg_match('/^\d{1,12}(\.\d{1,4})?$/D', $price) !== 1) {
            throw InvalidProductSchema::field('offers.price', sprintf('"%s" is not a non-negative plain decimal such as "19.99"', $price));
        }

        return $price;
    }
}
