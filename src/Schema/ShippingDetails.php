<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;

final readonly class ShippingDetails
{
    public string $rate;

    /**
     * @param  string|int|float  $rate  Shipping cost in the offer's currency; "0" for free shipping.
     * @param  string  $destinationCountry  ISO 3166-1 alpha-2 code, upper case.
     */
    public function __construct(
        string|int|float $rate,
        public string $destinationCountry,
        public int $handlingMinDays = 0,
        public int $handlingMaxDays = 1,
        public int $transitMinDays = 1,
        public int $transitMaxDays = 5,
    ) {
        $rate = is_float($rate) ? number_format($rate, 2, '.', '') : (string) $rate;
        if (preg_match('/^\d{1,12}(\.\d{1,4})?$/D', $rate) !== 1) {
            throw InvalidProductSchema::field('shipping.rate', sprintf('"%s" is not a non-negative plain decimal', $rate));
        }
        $this->rate = $rate;

        if (preg_match('/^[A-Z]{2}$/D', $destinationCountry) !== 1) {
            throw InvalidProductSchema::field('shipping.destinationCountry', sprintf('"%s" is not an upper-case ISO 3166-1 alpha-2 code', $destinationCountry));
        }
        self::assertRange($handlingMinDays, $handlingMaxDays, 'shipping.handling');
        self::assertRange($transitMinDays, $transitMaxDays, 'shipping.transit');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(string $currency): array
    {
        return [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => [
                '@type' => 'MonetaryAmount',
                'value' => $this->rate,
                'currency' => $currency,
            ],
            'shippingDestination' => [
                '@type' => 'DefinedRegion',
                'addressCountry' => $this->destinationCountry,
            ],
            'deliveryTime' => [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => self::days($this->handlingMinDays, $this->handlingMaxDays),
                'transitTime' => self::days($this->transitMinDays, $this->transitMaxDays),
            ],
        ];
    }

    private static function assertRange(int $min, int $max, string $field): void
    {
        if ($min < 0 || $max < $min || $max > 365) {
            throw InvalidProductSchema::field($field, sprintf('needs 0 <= min <= max <= 365 days, got %d..%d', $min, $max));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function days(int $min, int $max): array
    {
        return ['@type' => 'QuantitativeValue', 'minValue' => $min, 'maxValue' => $max, 'unitCode' => 'DAY'];
    }
}
